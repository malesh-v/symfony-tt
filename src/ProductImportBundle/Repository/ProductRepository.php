<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Repository;

use App\ProductImportBundle\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findOneByCode(string $productCode): ?Product
    {
        return $this->findOneBy(['productCode' => $productCode]);
    }
}
