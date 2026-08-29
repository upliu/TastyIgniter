<?php

declare(strict_types=1);

namespace Wechat\Dinein\OrderTypes;

use Igniter\Cart\Classes\AbstractOrderType;
use Igniter\Local\Facades\Location as LocationFacade;
use Override;

class DineIn extends AbstractOrderType
{
    #[Override]
    public function getOpenDescription(): string
    {
        return '堂食扫码点餐已开放';
    }

    #[Override]
    public function getOpeningDescription(string $format): string
    {
        return '堂食即将开始接待';
    }

    #[Override]
    public function getClosedDescription(): string
    {
        return '堂食暂未开放';
    }

    #[Override]
    public function getDisabledDescription(): string
    {
        return '本店未开启堂食';
    }

    #[Override]
    public function isActive(): bool
    {
        return $this->code === LocationFacade::orderType();
    }

    #[Override]
    public function isDisabled(): bool
    {
        return false;
    }
}
