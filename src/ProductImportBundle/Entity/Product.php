<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Entity;

use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;
use App\ProductImportBundle\Repository\ProductRepository;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'tblProductData')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'intProductDataId', type: 'integer', options: ['unsigned' => true])]
    private ?int $id = null;

    #[ORM\Column(name: 'strProductName', type: 'string', length: 50)]
    private string $productName;

    #[ORM\Column(name: 'strProductDesc', type: 'string', length: 255)]
    private string $description;

    #[ORM\Column(name: 'strProductCode', type: 'string', length: 10, unique: true)]
    private string $productCode;

    #[ORM\Column(name: 'dtmAdded', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $addedAt = null;

    #[ORM\Column(name: 'dtmDiscontinued', type: 'datetime', nullable: true)]
    private ?DateTimeInterface $discontinuedAt = null;

    #[ORM\Column(name: 'stmTimestamp', type: 'datetime', nullable: false, options: ['default' => 'CURRENT_TIMESTAMP'])]
    private DateTimeInterface $timestamp;

    #[ORM\Column(
        name: 'decPrice',
        type: 'decimal',
        precision: 10,
        scale: 2,
        nullable: false,
        options: ['default' => 0]
    )]
    private string $price = '0.00';

    #[ORM\Column(name: 'intStock', type: 'integer', nullable: false, options: ['default' => 0])]
    private int $stock = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProductName(): string
    {
        return $this->productName;
    }

    public function setProductName(string $productName): self
    {
        $this->productName = $productName;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getProductCode(): string
    {
        return $this->productCode;
    }

    public function setProductCode(string $productCode): self
    {
        $this->productCode = $productCode;

        return $this;
    }

    public function getAddedAt(): ?DateTimeInterface
    {
        return $this->addedAt;
    }

    public function setAddedAt(?DateTimeInterface $addedAt): self
    {
        $this->addedAt = $addedAt;

        return $this;
    }

    public function getDiscontinuedAt(): ?DateTimeInterface
    {
        return $this->discontinuedAt;
    }

    public function setDiscontinuedAt(?DateTimeInterface $discontinuedAt): self
    {
        $this->discontinuedAt = $discontinuedAt;

        return $this;
    }

    public function getTimestamp(): DateTimeInterface
    {
        return $this->timestamp;
    }

    public function setTimestamp(DateTimeInterface $timestamp): self
    {
        $this->timestamp = $timestamp;

        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function getStock(): int
    {
        return $this->stock;
    }

    public function setStock(int $stock): self
    {
        $this->stock = $stock;

        return $this;
    }
}
