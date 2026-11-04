<?php

declare(strict_types=1);

namespace App\AI\RAG;

use App\AI\Tools\RelativeDateMapperTool;
use App\Repository\AthleteRepository;
use App\Strava\ActivityRepositoryInterface;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\RAG;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;

class MyChatbot extends RAG
{
    public function __construct(
        private NeuronAdapterInterface $adapter,
        private DocumentFactoryInterface $documentFactory,
        private AthleteRepository $athletes,
        private ActivityRepositoryInterface $activities,
    ) {
        parent::__construct();
    }

    public function setStravaUserId(int $stravaUserId): void
    {
        $this->adapter->setStravaUserId($stravaUserId);
    }

    public function ingest(int $stravaUserId, ReportProgressInterface $progress): void
    {
        $this->adapter->setStravaUserId($stravaUserId);

        $activities = $this->activities->findByStravaUser($stravaUserId);

        // Avoid duplicates by replacing the documents for existing activities:
        $this->reindexBySource(
            iterator_to_array(
                $this->documentFactory->yieldDocuments(
                    $this->athletes->getByStravaId($stravaUserId),
                    $activities,
                    $progress
                )
            )
        );
    }

    protected function provider(): AIProviderInterface
    {
        return $this->adapter->createAIProvider();
    }

    protected function embeddings(): EmbeddingsProviderInterface
    {
        return $this->adapter->createEmbeddingsProvider();
    }

    protected function vectorStore(): VectorStoreInterface
    {
        return $this->adapter->createVectorStore();
    }

    /**
     * @return ToolInterface[]|ToolkitInterface[]
     */
    protected function tools(): array
    {
        return [
            new RelativeDateMapperTool(),
        ];
    }
}
