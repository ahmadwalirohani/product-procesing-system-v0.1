<?php
namespace App\Enums;

enum ActionTypes: string
{
    case ITEM_ADDITION = 'item-addition';
    case ITEM_ACTIVATION = 'item-activation';
    case ITEM_EDITION = 'item-edition';
    case ITEM_PURCHASE = 'item-purchase';
    case ITEM_PROCESS = 'item-process';
}