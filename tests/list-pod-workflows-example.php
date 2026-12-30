<?php

namespace Route4Me;

use Route4Me\V5\Enum\Endpoint;
use Route4Me\V5\PodWorkflows\Action;
use Route4Me\V5\PodWorkflows\Option;
use RuntimeException;

function curl_setopt_array($handle, $options)
{
    $GLOBALS['options'] = $options;

    return true;
}

function curl_exec($handle)
{
    $requests = &$GLOBALS['requests'];
    $options = $GLOBALS['options'];
    $expected = array_shift($requests);
    if (!$expected || $options[CURLOPT_URL] !== Endpoint::POD_WORKFLOW . '?' . http_build_query($expected[0])
        || !in_array('Authorization: Bearer offline', $options[CURLOPT_HTTPHEADER], true)
        || isset($options[CURLOPT_CUSTOMREQUEST]) || isset($options[CURLOPT_POST]) || isset($options[CURLOPT_POSTFIELDS])
    ) {
        throw new RuntimeException('Unexpected workflow listing request');
    }

    return json_encode($expected[1]);
}

function curl_getinfo($handle, $option)
{
    return 200;
}

$fullPage = [];
$fullOutput = '';
for ($index = 1; $index <= 50; ++$index) {
    $fullPage[] = ['workflow_guid' => 'w' . $index, 'title' => 'Workflow ' . $index];
    $fullOutput .= 'w' . $index . "\tWorkflow " . $index . PHP_EOL;
}
$questionnaire = ['question_content' => 'Delivered?', 'input_type' => 'select', 'answers' => ['Yes', 'No']];
$lastWorkflow = ['workflow_guid' => 'last', 'title' => 'Last', 'done_actions' => [
    ['type' => 'questionnaire', 'options' => $questionnaire],
    ['type' => 'select', 'options' => [['name' => 'Confirm', 'value' => 'yes'], ['name' => 'Decline', 'value' => 'no']]],
    ['type' => 'messageForDriver', 'options' => ['value' => 'Call first']],
]];
$pages = [
    [['per_page' => 50], [
        'data' => $fullPage,
        'next_page_cursor' => 'a+b/c',
    ]],
    [['per_page' => 50, 'cursor' => 'a+b/c'], [
        'data' => [$lastWorkflow],
        'next_page_cursor' => 'still-present',
    ]],
];
$oldKey = getenv('ROUTE4ME_API_KEY');
putenv('ROUTE4ME_API_KEY=offline');

try {
    foreach ([
        [$pages, $fullOutput . "last\tLast" . PHP_EOL],
        [[[['per_page' => 50], ['data' => [], 'next_page_cursor' => 'empty-page-cursor']]], ''],
        [[[['per_page' => 50], ['data' => $fullPage, 'next_page_cursor' => null]]], $fullOutput],
    ] as [$requests, $expectedOutput]) {
        ob_start();

        try {
            require __DIR__ . '/../examples/PodWorkflows/ListPodWorkflows.php';
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($requests !== [] || $output !== $expectedOutput) {
            throw new RuntimeException('The example did not stop after the last workflow page');
        }
        if ($expectedOutput === $fullOutput . "last\tLast" . PHP_EOL) {
            $actions = $page->data[0]->done_actions;
            if ($actions[0]->options !== $questionnaire || !($actions[1]->options[0] instanceof Option)
                || $actions[1]->options[0]->name !== 'Confirm' || $actions[1]->options[0]->value !== 'yes'
                || !($actions[1]->options[1] instanceof Option) || $actions[1]->options[1]->value !== 'no'
                || $actions[2]->options !== ['value' => 'Call first']) {
                throw new RuntimeException('Action options or legacy option-list hydration changed');
            }
        }
    }
    $action = new Action(['options' => (object)$questionnaire]);
    if ($action->options !== $questionnaire || (new Action(['options' => []]))->options !== []) {
        throw new RuntimeException('Questionnaire objects or empty option lists changed');
    }
    foreach ([
        ['value' => 'Call first'],
        ['custom' => ['enabled' => false, 'count' => 0, 'value' => null]],
        [1 => ['name' => 'Sparse', 'value' => 'one']],
        [1 => ['value' => 'one'], 0 => ['value' => 'zero']],
    ] as $optionsMap) {
        foreach ([$optionsMap, (object)$optionsMap] as $input) {
            if ((new Action(['options' => $input]))->options !== $optionsMap) {
                throw new RuntimeException('Non-list action options must be preserved unchanged');
            }
        }
    }
} finally {
    putenv($oldKey === false ? 'ROUTE4ME_API_KEY' : 'ROUTE4ME_API_KEY=' . $oldKey);
}
