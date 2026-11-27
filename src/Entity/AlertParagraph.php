<?php
declare(strict_types=1);

namespace LotGD2\Entity;

class AlertParagraph extends Paragraph
{
    public function __construct(
        public string $id {
            get => $this->id;
        },
        public string $text {
            get => $this->text;
        },
        /**
         * @var array<string, mixed>
         */
        public array $context = [] {
            get => $this->context;
            set => $value;
        },
        public bool $translated = false {
            get => $this->translated;
        },
        /**
         * @var array<string, mixed>
         */
        public array $kwargs = [] {
            get => $this->kwargs;
        },

        public ?string $color = null {
            get => $this->color;
        }
    ) {
        
    }
}