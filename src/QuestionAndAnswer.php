<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class QuestionAndAnswer
{
    public function __construct(public string $question, public string $answer)
    {
    }
}
