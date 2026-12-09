## Sending contents to a pipeline

A pipeline is reached by its lineage — the same from one version to the next; a run computes its last published version. `$client->pipelines()` gives a `PipelineClient`:

```php
$pipelines = $client->pipelines();

// Contents sent, what the step `turns` made of them read back: run, waited for, read.
$results = $pipelines->process(
    lineage: '01a25b90-4677-7724-a2a1-b52c737c1d1d',
    elements: [[
        'type' => 'content/json',          // the content type of the value
        'key' => 'debate-42',              // what ties the result back to it
        'port' => 'debates.content/json',  // the input port: <first step>.<type>
        'data' => ['title' => '…', 'segments' => [/* … */]],
    ]],
    step: 'turns',
    scope: 'named:speech',                 // the shared state when none
);

foreach ($results as $artifact) {
    $artifact->getKey();   // 'debate-42'
    $artifact->getType();  // the content type the step made
    $artifact->getValue(); // its value
}
```

- `process()` keeps the artifacts whose key is one of the keys sent. A step that keys its elements otherwise — a `json_map` keyed by a field — is read with `fetchArtifacts()`.
- A run ended in error, or not settled within `timeout` seconds (1800 by default), throws a `PipelineRunException`, the run with it (`getRun()`).
- An element the pipeline failed on comes back as an artifact of type `process/error`.
- `refresh: true` computes everything again, what is unchanged too.

## The steps one by one

```php
$run = $pipelines->run($lineage, $elements, 'named:speech');   // asked: PipelineRun
$run = $pipelines->waitRun($run->getId(), timeout: 600);        // until it settles
$run->isComplete(); $run->isError(); $run->getReport();

$after = null;
do {
    $page = $pipelines->fetchArtifacts($lineage, 'turns', 'named:speech', $after, 1000);
    foreach ($page->getItems() as $artifact) { /* … */ }
    $after = $page->getNext();
} while (null !== $after);
```

A run of more than half an hour may be cut by the broker carrying it: send contents in batches a run gets through well within that.
