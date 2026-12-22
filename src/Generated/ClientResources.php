<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Generated;

/** The client's resources and root methods (used by Qwiktest\Client). */
trait ClientResources
{
    public readonly \Qwiktest\Resources\Tests $tests;
    public readonly \Qwiktest\Resources\Sections $sections;
    public readonly \Qwiktest\Resources\Questions $questions;
    public readonly \Qwiktest\Resources\QuestionBanks $questionBanks;
    public readonly \Qwiktest\Resources\RecurringTests $recurringTests;
    public readonly \Qwiktest\Resources\Series $series;
    public readonly \Qwiktest\Resources\Exports $exports;
    public readonly \Qwiktest\Resources\Launches $launches;
    public readonly \Qwiktest\Resources\Attempts $attempts;
    public readonly \Qwiktest\Resources\Enrollments $enrollments;
    public readonly \Qwiktest\Resources\Students $students;
    public readonly \Qwiktest\Resources\Groups $groups;
    public readonly \Qwiktest\Resources\WebhookEndpoints $webhookEndpoints;
    public readonly \Qwiktest\Resources\Events $events;
    public readonly \Qwiktest\Resources\Forms $forms;
    public readonly \Qwiktest\Resources\Products $products;
    public readonly \Qwiktest\Resources\Orders $orders;
    public readonly \Qwiktest\Resources\Buyers $buyers;

    private function initResources(): void
    {
        $this->tests = new \Qwiktest\Resources\Tests($this);
        $this->sections = new \Qwiktest\Resources\Sections($this);
        $this->questions = new \Qwiktest\Resources\Questions($this);
        $this->questionBanks = new \Qwiktest\Resources\QuestionBanks($this);
        $this->recurringTests = new \Qwiktest\Resources\RecurringTests($this);
        $this->series = new \Qwiktest\Resources\Series($this);
        $this->exports = new \Qwiktest\Resources\Exports($this);
        $this->launches = new \Qwiktest\Resources\Launches($this);
        $this->attempts = new \Qwiktest\Resources\Attempts($this);
        $this->enrollments = new \Qwiktest\Resources\Enrollments($this);
        $this->students = new \Qwiktest\Resources\Students($this);
        $this->groups = new \Qwiktest\Resources\Groups($this);
        $this->webhookEndpoints = new \Qwiktest\Resources\WebhookEndpoints($this);
        $this->events = new \Qwiktest\Resources\Events($this);
        $this->forms = new \Qwiktest\Resources\Forms($this);
        $this->products = new \Qwiktest\Resources\Products($this);
        $this->orders = new \Qwiktest\Resources\Orders($this);
        $this->buyers = new \Qwiktest\Resources\Buyers($this);
    }

    /**
     * The key you are using, its workspace, scopes and limits.
     *
     * GET /v1/me
     *
     * @param array{timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed>
     */
    public function me(array $options = []): array
    {
        return $this->call('me', [], [], null, $options);
    }
}
