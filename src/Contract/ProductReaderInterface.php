<?php

declare(strict_types=1);

namespace App\Contract;

use App\Dto\ProductDto;
use App\Exception\ProductReaderException;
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
