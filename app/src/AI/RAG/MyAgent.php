<?php

declare(strict_types=1);

namespace App\AI\RAG;

use App\AI\Tools\RelativeDateMapperTool;
use NeuronAI\Agent\Agent;
use NeuronAI\Agent\SystemPrompt;
use NeuronAI\Chat\Messages\SystemMessage;
use NeuronAI\Providers\AIProviderInterface;
use NeuronAI\Tools\ToolInterface;
use NeuronAI\Tools\Toolkits\ToolkitInterface;

class MyAgent extends Agent
{
    public function __construct(private NeuronAdapterInterface $adapter)
    {
        parent::__construct();
    }

    protected function provider(): AIProviderInterface
    {
        return $this->adapter->createAIProvider();
    }

    protected function instructions(): SystemMessage
    {
        return new SystemMessage(
            <<<'PROMPT'
            You are a helpful AI Agent created with Neuron AI framework.
            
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

    /**
     * Attach middleware to nodes.
     */
    protected function middleware(): array
    {
        return [
            // ToolNode::class => [],
        ];
    }
}
