<?php
declare(strict_types=1);

namespace LotGD2\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityNotFoundException;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use LotGD2\Entity\Mapped\Attachment;

/**
 * @extends ServiceEntityRepository<Attachment>
 */
class AttachmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $manager)
    {
        parent::__construct($manager, Attachment::class);
    }

    public function getBaseQuery(): QueryBuilder
    {
        return $this->createQueryBuilder("a");
    }

    /**
     * @param class-string $attachmentClass
     * @return Attachment
     */
    public function getOneByAttachmentClass(string $attachmentClass): Attachment
    {
        return $this->getBaseQuery()
            ->andWhere("a.attachmentClass = :attachmentClass")
            ->setParameter("attachmentClass", $attachmentClass)
            ->getQuery()
            ->getOneOrNullResult() ??
            throw new EntityNotFoundException("Attachment with class $attachmentClass not found");
    }
}