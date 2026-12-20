<?php
declare(strict_types=1);

namespace LotGD2\Game\Scene;

use LotGD2\Entity\Action;
use LotGD2\Entity\ActionGroup;
use LotGD2\Entity\Mapped\Scene;
use LotGD2\Entity\Mapped\Stage;
use LotGD2\Entity\Paragraph;
use LotGD2\Game\Error\GameError;
use LotGD2\Game\Error\SpecialNotFoundError;
use LotGD2\Game\Random\DiceBagInterface;
use LotGD2\Game\Scene\SceneTemplate\SpecialTemplate;
use LotGD2\Repository\SceneRepository;
use Psr\Log\LoggerInterface;

/**
 * Offers utility methods for 'forest specials' that interrupt normal scene flow.
 */
class SpecialService
{
    public const string StageReferrerProperty = "lotgd2_specialService_referrer";
    public const string ErrorParagraph = "lotgd2_paragraph_specialService_error";

    public function __construct(
        private readonly SceneRepository $sceneRepository,
        private readonly DiceBagInterface $diceBag,
        private readonly SceneRenderer $renderer,
        private readonly LoggerInterface $logger,
    ) {

    }

    /**
     * @return Scene
     * @throws SpecialNotFoundError
     */
    public function getRandomSpecial(): Scene
    {
        $specials = $this->sceneRepository->findByTag(SpecialTemplate::SceneTag);

        if (empty($specials)) {
            throw new SpecialNotFoundError("There are no specials available.");
        }

        $specials
            |> count(...)
            |> (fn($x) => sprintf("Found %s specials: ", $x))
            |> (fn($x) => $this->logger->debug($x, ["specials" => array_map(fn(Scene $scene): string => (string)$scene, $specials),]));

        return $this->diceBag->pick($specials)[0];
    }

    /**
     * @param Stage $stage
     * @return void
     * @throws SpecialNotFoundError|GameError
     */
    public function runSpecial(Stage $stage): void
    {
        $special = $this->getRandomSpecial();

        // Set referrer scene
        $stage->setProperty(self::StageReferrerProperty, $stage->scene->id);

        // Render scene defaults
        $this->renderer->render($stage, $special);

        // Overwrite title
        $stage->title = "Something happened!";

        // Render scene template if one given
        if ($special->templateClass) {
            $this->renderer->renderOnSceneChange($stage, $special, new Action());
        } else {
            // If not, we must add the actions
            $this->addReturnAction($stage);
        }
    }

    /**
     * @param Stage $stage
     * @return Scene
     * @throws GameError
     */
    private function getReferrerScene(Stage $stage): Scene
    {
        $sceneId = $stage->getProperty(self::StageReferrerProperty);
        $scene = null;

        // Find the original scene
        if ($sceneId !== null) {
            $scene = $this->sceneRepository->find($sceneId);
        }

        // If not found, get default scene
        if ($scene === null) {
            $scene =  $this->sceneRepository->getDefaultScene();
        }

        // If not found, we have a problem.
        if ($scene === null) {
            $this->logger->critical("Restoration of scene {$sceneId} was not possible and default scene was not found.");
            throw new GameError("Restoration of scene {$sceneId} was not possible, and default scene was not found.");
        }

        return $scene;
    }

    /**
     * Adds an action to the current stage that returns to the original scene.
     * @param Stage $stage
     * @param string $title
     * @return void
     * @throws GameError
     */
    public function addReturnAction(Stage $stage, string $title = "Continue"): void
    {
        $scene = $this->getReferrerScene($stage);

        $stage->addAction(ActionGroup::EMPTY, new Action(
            scene: $scene,
            title: $title,
        ));
    }

    /**
     * Restores the original action of the scene.
     * @param Stage $stage
     * @return void
     * @throws GameError
     */
    public function restoreOriginalActions(Stage $stage): void
    {
        $scene = $this->getReferrerScene($stage);

        $decoyStage = clone $stage;

        $this->renderer->render($decoyStage, $scene);
        $this->renderer->renderOnSceneChange($decoyStage, $scene, new Action());

        $stage->actionGroups = $decoyStage->actionGroups;

        unset($decoyStage);
    }

    /**
     * @param Stage $stage
     * @param string $errorLogMessage
     * @param array<string, mixed> $errorContext
     * @return void
     * @throws GameError
     */
    public function errorReturn(Stage $stage, string $errorLogMessage, array $errorContext): void
    {
        $this->restoreOriginalActions($stage);

        $stage->paragraphs = [
            new Paragraph(
                id: self::ErrorParagraph,
                text: <<<'Twig'
                    A heavy fog creeps through the area, making it impossible to see anything. 
                    You realize that you are back to where you started. Weird.
                    Twig,
            )
        ];

        $this->logger->error($errorLogMessage, [
            "scene" => $stage->scene,
            ... $errorContext
        ]);
    }
}
