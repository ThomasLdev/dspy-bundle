<?php

declare(strict_types=1);

namespace Tldev\DspyBundle\Tests\Unit\Module;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tldev\DspyBundle\Attribute\InputField;
use Tldev\DspyBundle\Attribute\OutputField;
use Tldev\DspyBundle\Attribute\Signature;
use Tldev\DspyBundle\LLM\LlmInterface;
use Tldev\DspyBundle\Module\AbstractModule;
use Tldev\DspyBundle\Module\Predict;
use Tldev\DspyBundle\Prediction\Prediction;
use Tldev\DspyBundle\Signature\SignatureMetadata;

final class ModuleCompositionTest extends TestCase
{
    #[Test]
    public function itDiscoversNamedPredictorsInComposedModule(): void
    {
        $llm = $this->createMock(LlmInterface::class);

        $module = new TwoStepStub($llm);
        $predictors = $module->namedPredictors();

        self::assertCount(2, $predictors);
        self::assertArrayHasKey('step1', $predictors);
        self::assertArrayHasKey('step2', $predictors);
        self::assertInstanceOf(Predict::class, $predictors['step1']);
        self::assertInstanceOf(Predict::class, $predictors['step2']);
    }

    #[Test]
    public function itDiscoversPredictorsInArrays(): void
    {
        $llm = $this->createMock(LlmInterface::class);

        $module = new ArrayStepsStub($llm);
        $predictors = $module->namedPredictors();

        self::assertCount(3, $predictors);
        self::assertArrayHasKey('steps[0]', $predictors);
        self::assertArrayHasKey('steps[1]', $predictors);
        self::assertArrayHasKey('steps[2]', $predictors);
    }

    #[Test]
    public function itDiscoversNamedSubModules(): void
    {
        $llm = $this->createMock(LlmInterface::class);

        $module = new TwoStepStub($llm);
        $subModules = $module->namedSubModules();

        self::assertCount(2, $subModules);
        self::assertArrayHasKey('step1', $subModules);
        self::assertArrayHasKey('step2', $subModules);
    }

    #[Test]
    public function singlePredictModuleFindsItself(): void
    {
        $llm = $this->createMock(LlmInterface::class);

        $module = new Predict(CompQaStub::class, $llm);
        $predictors = $module->namedPredictors();

        self::assertCount(1, $predictors);
        self::assertArrayHasKey('self', $predictors);
    }

    #[Test]
    public function namedParametersDeduplicatesByIdentity(): void
    {
        $llm = $this->createMock(LlmInterface::class);

        $module = new SharedPredictStub($llm);
        $predictors = $module->namedPredictors();

        // shared is referenced twice but should only appear once
        self::assertCount(1, $predictors);
    }

    #[Test]
    public function composedModuleForwardCallsChildren(): void
    {
        $llm = $this->createMock(LlmInterface::class);
        $llm->method('generate')
            ->willReturn("[[ ## answer ## ]]\nResult\n\n[[ ## completed ## ]]");

        $module = new TwoStepStub($llm);
        $prediction = $module->forward([
            'question' => 'Test?',
        ]);

        self::assertSame('Result', $prediction->get('answer'));
    }
}

// --- Test stubs ---

#[Signature(description: 'QA')]
class CompQaStub
{
    #[InputField(desc: 'Q')]
    public string $question;

    #[OutputField(desc: 'A')]
    public string $answer;
}

class TwoStepStub extends AbstractModule
{
    public Predict $step1;

    public Predict $step2;

    public function __construct(LlmInterface $llm)
    {
        $this->step1 = new Predict(CompQaStub::class, $llm);
        $this->step2 = new Predict(CompQaStub::class, $llm);
    }

    public function forward(array $inputs): Prediction
    {
        $intermediate = $this->step1->call($inputs);

        return $this->step2->call([
            'question' => $inputs['question'] . ' ' . ($intermediate->get('answer') ?? ''),
        ]);
    }

    public function getSignatureClass(): string
    {
        return CompQaStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return $this->step2->getSignatureMetadata();
    }
}

class ArrayStepsStub extends AbstractModule
{
    /**
     * @var Predict[]
     */
    public array $steps;

    public function __construct(LlmInterface $llm)
    {
        $this->steps = [
            new Predict(CompQaStub::class, $llm),
            new Predict(CompQaStub::class, $llm),
            new Predict(CompQaStub::class, $llm),
        ];
    }

    public function forward(array $inputs): Prediction
    {
        $result = $this->steps[0]->call($inputs);
        $counter = \count($this->steps);
        for ($i = 1; $i < $counter; ++$i) {
            $result = $this->steps[$i]->call($inputs);
        }

        return $result;
    }

    public function getSignatureClass(): string
    {
        return CompQaStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return null;
    }
}

class SharedPredictStub extends AbstractModule
{
    public Predict $a;

    public Predict $b;

    public function __construct(LlmInterface $llm)
    {
        $shared = new Predict(CompQaStub::class, $llm);
        $this->a = $shared;
        $this->b = $shared; // same instance
    }

    public function forward(array $inputs): Prediction
    {
        return $this->a->call($inputs);
    }

    public function getSignatureClass(): string
    {
        return CompQaStub::class;
    }

    public function getSignatureMetadata(): ?SignatureMetadata
    {
        return null;
    }
}
