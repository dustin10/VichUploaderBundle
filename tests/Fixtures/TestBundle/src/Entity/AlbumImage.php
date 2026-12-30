<?php

namespace Vich\TestBundle\Entity;

use Symfony\Component\HttpFoundation\File\File;
use Vich\UploaderBundle\Mapping\Attribute as Vich;

/**
 * Its identifier is a plain field and an association.
 */
#[Vich\Uploadable]
class AlbumImage
{
    #[Vich\UploadableField(mapping: 'image_mapping', fileNameProperty: 'imageName')]
    protected ?File $imageFile = null;

    public function __construct(protected int $position, protected Album $album, protected ?string $imageName = null)
    {
    }

    public function setImageFile(?File $imageFile): void
    {
        $this->imageFile = $imageFile;
    }

    public function getImageFile(): ?File
    {
        return $this->imageFile;
    }

    public function setImageName(?string $imageName): void
    {
        $this->imageName = $imageName;
    }

    public function getImageName(): ?string
    {
        return $this->imageName;
    }
}
