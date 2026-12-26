<?php

namespace App\Enums;

enum ActorType: string
{
    case Agent = 'agent';
    case Human = 'human';
    case System = 'system';
}
