<?php

declare(strict_types=1);

namespace App\Enums;

enum StockMovementType: string
{
    case Opening = 'opening';
    case Receive = 'receive';
    case SaleDeduction = 'sale_deduction';
    case SaleReversal = 'sale_reversal';
    case AdjustIn = 'adjust_in';
    case AdjustOut = 'adjust_out';
    case Waste = 'waste';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case StocktakeIn = 'stocktake_in';
    case StocktakeOut = 'stocktake_out';
    case PurchaseReturn = 'purchase_return';
    case Reversal = 'reversal';

    public function isInbound(): bool
    {
        return in_array($this, [
            self::Opening,
            self::Receive,
            self::SaleReversal,
            self::AdjustIn,
            self::TransferIn,
            self::StocktakeIn,
        ], true);
    }
}
