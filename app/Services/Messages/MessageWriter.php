<?php

namespace App\Services\Messages;

interface MessageWriter
{
    /**
     * @param  array{niche:string, business_name:string, city:string, locality:string, signals:list<string>, variant:string, facts:list<string>, sender_name:string}  $context
     */
    public function write(array $context): string;
}
