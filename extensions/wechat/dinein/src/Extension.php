<?php

declare(strict_types=1);

namespace Wechat\Dinein;

use Igniter\System\Classes\BaseExtension;
use Wechat\Dinein\OrderTypes\DineIn;

class Extension extends BaseExtension
{
    public function registerOrderTypes(): array
    {
        return [
            DineIn::class => [
                'code' => 'dinein',
                'name' => '堂食',
            ],
        ];
    }
}
