<?php

declare(strict_types=1);

namespace App\ProductImportBundle\Contract;

use App\ProductImportBundle\Dto\ProductDto;
use App\ProductImportBundle\Exception\ProductReaderException;
use Generator;

interface ProductReaderInterface
{
    /**
     * @return Generator<ProductDto>
     *
     * @throws ProductReaderException
     */
    public function read(): Generator;
}
