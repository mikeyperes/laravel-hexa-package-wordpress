<?php

namespace hexa_package_wordpress\Tests\Support;

/** Lets a fake WP Toolkit answer the receipt-wrapped programs WordPressManagerService::evaluatePhp sends. */
trait AnswersWordPressEvaluations
{
    /** Return the program the caller submitted, unpacked from its receipt wrapper, so tests can read it. */
    private function submittedProgram(string $wrapped): string
    {
        $this->assertSame(1, preg_match("/base64_decode\\('([^']+)'\\)/", $wrapped, $match), 'The program was not receipt-wrapped.');

        return (string) base64_decode($match[1], true);
    }

    /** Surround output with this run's own receipts, as a site that ran the whole program does. */
    private function completedOutput(string $wrapped, string $stdout): string
    {
        $this->assertSame(1, preg_match('/HEXA_EVAL_BEGIN:([a-f0-9]{32})/', $wrapped, $match), 'The program carries no receipt.');

        return "\nHEXA_EVAL_BEGIN:{$match[1]}\n{$stdout}\nHEXA_EVAL_END:{$match[1]}\n";
    }
}
