<?php

namespace App\Enums;

enum StockOperationType: string
{
    case SUPPLY = 'supply';
    case SALE = 'sale';
    case TRANSFER = 'transfer';
}
