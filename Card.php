<?php

class Card 
{
    public function __construct(
        private readonly string $slug,
        private readonly string $label,
        private readonly string $imagePath
    ) {
    }

    public function slug(): string
    {
        return $this->slug;
    }

    public function label(): string
    {
        return $this->label;
    }

    public function imagePath(): string
    {
        return $this->imagePath;
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'label' => $this->label,
            'image' => $this->imagePath,
        ];
    }
}
