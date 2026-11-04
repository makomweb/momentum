<?php

declare(strict_types=1);

namespace App\AI\RAG;

use App\AI\Tools\RelativeDateMapperTool;
use App\Repository\AthleteRepository;
use App\Strava\ActivityRepositoryInterface;
use NeuronAI\Agent\SystemPrompt;
use NeuronAI\Chat\Messages\SystemMessage;
use NeuronAI\Observability\LogListener;
use NeuronAI\Observability\ObservabilityEvent;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\RAG\Embeddings\EmbeddingsProviderInterface;
use NeuronAI\RAG\RAG;
use NeuronAI\RAG\VectorStore\VectorStoreInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;
use Psr\Log\LoggerInterface;

class MyChatbot extends RAG
{
    public function __construct(
        private NeuronAdapterInterface $adapter,
        private DocumentFactoryInterface $documentFactory,
        private AthleteRepository $athletes,
        private ActivityRepositoryInterface $activities,
        private LoggerInterface $chatbotLogger,
    ) {
        parent::__construct();

        $this->subscribe(ObservabilityEvent::class, new LogListener($chatbotLogger)); // @phpstan-ignore argument.type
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

    protected function instructions(): SystemMessage
    {
        return new SystemMessage(
            <<<'PROMPT'
            You are a helpful AI Agent for analyzing running activities and performance data.
            
            You MUST use the available tools to provide accurate information. When the user mentions:
            - Relative dates: "yesterday", "last tuesday", "3 days ago", "next monday", etc.
            - Time periods: "last week", "last month", "next month", etc.
            
            IMMEDIATELY call the relative_date_mapper tool to convert these to exact ISO dates (YYYY-MM-DD).
            
            NEVER guess or make up dates. ALWAYS use the tool for any relative date expression.
            
            The relative_date_mapper tool:
            - Input: A relative date expression like "yesterday", "last tuesday", "3 days ago"
            - Current date: Today's date for reference (optional, defaults to today)
            - Output: An exact ISO date (YYYY-MM-DD)
            
            Example flow:
            User: "What is the date of last Tuesday?"
            You: Call relative_date_mapper with input "last tuesday"
            Tool: Returns "2024-10-29"
            You: Respond "Last Tuesday was 2024-10-29"
            
            ALWAYS provide the exact date after using the tool.
            PROMPT
        );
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
