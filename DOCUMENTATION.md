# Naming Guide

This document explains the key terms used in this bundle. Most come from the DSPy framework (Stanford NLP) and have specific meanings in the context of LLM prompt optimization.

## Core Concepts

### Signature

A **declaration of what a module does** — its inputs and outputs. Think of it like a function signature, but for an LLM call. You don't write the prompt; you describe what goes in and what comes out.

```php
#[Signature(description: 'Translate a product review')]
class TranslateReview
{
    #[InputField(desc: 'The review text to translate')]
    public string $reviewText;

    #[OutputField(desc: 'The translated text as JSON')]
    public string $translationJson;
}
```

**Analogy:** A Signature is to a prompt what an interface is to a class — it defines the contract, not the implementation.

### Module

A **unit of LLM interaction** that takes inputs and produces a Prediction. Modules are composable — a module can call other modules internally, just like functions calling functions.

| Module | What it does |
|--------|-------------|
| `Predict` | The basic module — builds a prompt from the Signature, calls the LLM, parses the response |
| `ChainOfThought` | Like Predict, but forces the LLM to reason step-by-step before answering (adds a `reasoning` output field) |

A composed module looks like this:

```php
class RAG extends AbstractModule
{
    public Predict $retrieve;        // Step 1: find relevant context
    public ChainOfThought $generate; // Step 2: answer using context

    public function forward(array $inputs): Prediction
    {
        $context = $this->retrieve->call($inputs);
        return $this->generate->call([...$inputs, 'context' => $context]);
    }
}
```

### forward() vs call()

- **`forward()`** — the pure implementation. Your logic goes here.
- **`call()`** — wraps `forward()` with the middleware chain (tracing, logging, etc.). Composed modules should always use `call()` on their children so middlewares can observe the calls.

### Prediction

The **output of a module** — a named bag of string values matching the Signature's output fields. Like a DTO for LLM responses.

```php
$prediction = $module->forward(['question' => 'Capital of France?']);
$prediction->get('answer'); // "Paris"
```

### Example

A **single data point** — a dictionary of key/value pairs, split into inputs and labels (expected outputs). Used for training and evaluation.

```php
$example = (new Example([
    'question' => 'Capital of France?',
    'answer' => 'Paris',
]))->withInputs(['question']);

$example->inputs(); // ['question' => 'Capital of France?']
$example->labels(); // ['answer' => 'Paris']
```

### Dataset

A **collection of Examples**. Can be split into train/eval sets.

## Optimization

### Optimizer

An optimizer takes an **unoptimized module** and a **training dataset**, and returns an **optimized module** with better prompts. The module itself doesn't change — what changes are the **instructions** and **demos** (few-shot examples) attached to it.

```
compile(module, trainset) → optimized module
```

### BootstrapFewShot

The simplest optimizer. Algorithm:

1. Run the module on each training example
2. Score each result with a metric
3. Keep the best-scoring (input, output) pairs as **demos**
4. Attach those demos to the module

The demos are injected into every future LLM call as few-shot examples — the LLM sees "here are examples of good outputs" before producing its own.

### Mipro (MIPROv2)

A more advanced optimizer. Three phases:

1. **Generate demo candidates** — runs BootstrapFewShot multiple times with different shuffles to get diverse demo sets
2. **Generate instruction candidates** — asks the LLM itself to propose different instructions for the task
3. **Search** — tries random combinations of (instruction, demos) and keeps the best one

### Demo (few-shot example)

A **complete example** (inputs + outputs) injected into the prompt to show the LLM what good output looks like. The optimizer selects the best demos automatically.

In the actual LLM conversation, demos appear as user/assistant message pairs before the real request:

```
system: [task description]
user: [demo 1 inputs]          ← few-shot
assistant: [demo 1 outputs]    ← few-shot
user: [demo 2 inputs]          ← few-shot
assistant: [demo 2 outputs]    ← few-shot
user: [real inputs]             ← actual request
```

## Evaluation

### Metric

A **scoring function** that measures how good a Prediction is. Returns a float from 0.0 (worst) to 1.0 (best).

| Metric | What it checks |
|--------|---------------|
| `ExactMatchMetric` | Prediction field equals expected value exactly |
| `ContainsMetric` | Prediction field contains a specific substring |
| `JsonValidMetric` | Prediction field is valid JSON with required keys |
| `LlmJudgeMetric` | Asks another LLM to judge quality (e.g. "is this translation faithful?") |
| `CompositeMetric` | Weighted combination of multiple metrics |

### Evaluator

Runs a module on every example in a dataset, scores each with a metric, and returns aggregate results (average, min, max).

## Infrastructure

### LlmInterface

The abstraction for calling a language model. The bundle ships with `SymfonyAiAdapter` (wraps Symfony AI Platform). You can implement your own for any LLM provider.

### ParameterInterface

A **marker interface** on modules that can be optimized (their demos and instructions can be tuned). `Predict` and `ChainOfThought` implement it. A composed parent module (like RAG above) typically does not — it's a container, not a learnable component.

### Middleware

Wraps `call()` to observe or modify module execution. Pattern identical to Symfony Messenger / PSR-15 HTTP middleware.

| Middleware | Purpose |
|-----------|---------|
| `TracingMiddleware` | Records every predictor call (used internally by optimizers) |
| Custom | Logging, cost tracking, caching, rate limiting — anything you need |

### Trace / TraceEntry

A **record of a single predictor call** during execution: which module was called, with what inputs, and what it returned. Used by optimizers to extract per-predictor demos in composed programs.

## File Markers

The bundle uses DSPy's standard field marker format in LLM prompts:

```
[[ ## fieldName ## ]]
field value here

[[ ## completed ## ]]
```

These markers let the ResponseParser reliably extract output fields from LLM responses, even when the content contains special characters or multiple lines.
