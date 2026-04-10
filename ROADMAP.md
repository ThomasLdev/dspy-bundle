# Roadmap

## Done

- [x] Signatures (PHP attributes → SignatureMetadata)
- [x] Predict module (forward → prompt → LLM → parse)
- [x] ChainOfThought (reasoning field injection)
- [x] `[[ ## field ## ]]` marker format (DSPy ChatAdapter compat)
- [x] Multi-turn prompt structure (system → demo pairs → user)
- [x] BootstrapFewShot optimizer (single + multi-predictor)
- [x] MIPROv2 with Random Search (instruction + demo optimization)
- [x] Dataset / Example / JsonFileLoader
- [x] Metrics (ExactMatch, Contains, JsonValid, LlmJudge, Composite)
- [x] Evaluator
- [x] Middleware architecture (ModuleMiddlewareInterface, TracingMiddleware)
- [x] Module composition (namedParameters, namedPredictors, namedSubModules)
- [x] Tracing system via middleware (per-predictor demo extraction)
- [x] ParameterInterface marker
- [x] SignatureMetadata on AbstractModule
- [x] Deep clone (__clone on AbstractModule)
- [x] State persistence (JsonFileStorage)
- [x] CLI commands (dspy:evaluate, dspy:optimize, dspy:inspect)

## P1 — Next

- [ ] **Teacher/student in BootstrapFewShot** — use a stronger model (e.g. Opus) to generate traces, inject demos into a weaker model (e.g. Haiku). Common DSPy pattern for cost optimization.
- [ ] **TPE search strategy** — native PHP Tree-structured Parzen Estimator as an alternative to RandomSearch in Mipro. More efficient exploration of the (instruction, demos) space.

## P2 — Later

- [ ] **Typed fields beyond string** — support int, float, list, custom types in signatures with automatic serialization/deserialization. Currently all fields are string.
- [ ] **ReAct module** — reasoning + tool use pattern (LLM decides which tool to call, observes result, reasons again).
- [ ] **Retrieve module** — vector-store integration for RAG patterns.

## P3 — Polish

- [ ] **DI integration** — service definitions, auto-wiring, configuration schema in DspyExtension. Register LLM adapters, metrics, optimizers in the Symfony container.
- [ ] **Async/parallel evaluation** — use Symfony HttpClient async or Fibers to parallelize LLM calls during evaluation and optimization.
- [ ] **Prompt caching** — cache LLM responses during optimization to avoid redundant API calls.
