<?php

namespace HMsoft\Cms\Contracts;

interface Activable
{

    public function getActiveColumnName(): string;


    public  function shouldApplyActiveScope(): bool;
}
