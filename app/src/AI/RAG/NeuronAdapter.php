<?php

declare(strict_types=1);

namespace App\AI\RAG;

use App\AI\Config;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Providers\Ollama\Ollama;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\Embeddings\OllamaEmbeddingsProvider;
use NeuronAI\RAG\VectorStore\FileVectorStore;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use Psr\Log\LoggerInterface;

final class NeuronAdapter implements NeuronAdapterInterface
{
    private ?int $stravaUserId = null;

    public function __construct(
        private readonly Config $config,
        private string $vectorStoreDirectory,
        private LoggerInterface $chatbotLogger,
    ) {
    }

    public function setStravaUserId(int $stravaUserId): void
    {
        $this->chatbotLogger->debug(sprintf('Initializing NeuronAdapter for user "%d".', $stravaUserId));

        $this->stravaUserId = $stravaUserId;
    }

    public function createAIProvider(): AIProviderInterface
    {
        $this->chatbotLogger->debug(sprintf('Providing API via: "%s".', $this->config));

        return new Ollama(
            url: $this->config->getApiEndpoint(),
            model: $this->config->llm,
        );
    }

    public function createEmbeddingsProvider(): EmbeddingsProviderInterface
    {
        $this->chatbotLogger->debug(sprintf('Providing embeddings via: "%s".', $this->config));

        return new OllamaEmbeddingsProvider(
            url: $this->config->getApiEndpoint(),
            model: $this->config->embeddingsModel,
        );
    }

    public function createVectorStore(): VectorStoreInterface
    {
        assert(is_int($this->stravaUserId), sprintf('Call %s::setStravaId() first!', __CLASS__));

        $this->chatbotLogger->debug(sprintf('Opening vector store at "%s" for user "%d".', $this->vectorStoreDirectory, $this->stravaUserId));

        return new FileVectorStore(
            directory: $this->vectorStoreDirectory,
            name: sprintf('strava_activities_%d', $this->stravaUserId)
        );
    }
}
