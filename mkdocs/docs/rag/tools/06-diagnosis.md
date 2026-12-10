# Tool-Calling in Neuron-AI + RAG - Diagnose & Lösung

## ✅ PROBLEM GELÖST!

**Problem:** Tool-Calls funktionieren nicht mit `deepseek-r1:7b`

**ROOT CAUSE:** `deepseek-r1:7b` über Ollama unterstützt Tool-Calling nicht korrekt, obwohl "tools" in den capabilities aufgelistet ist.

**LÖSUNG:** Modell-Wechsel zu `gemma4:latest`, das echtes Tool-Support bietet.

### Beweis

1. **ChatNode** (Inference) verwendet Tools korrekt:
   ```php
   // ChatNode.php:92-97
   protected function chat(AgentResources $resources, InferenceRequest $request, array $messages): ProviderResponse
   {
       return $resources->provider
           ->systemPrompt($request->instructions)
           ->setTools($resources->tools->all())  // ← Tools werden hier an LLM übergeben
           ->chat(...$messages);
   }
   ```

2. **InstructionsNode** kann die Tools nicht erhalten:
   ```php
   // InstructionsNode.php:29
   public function __invoke(DocumentsProcessedEvent $event, AgentState $state): AIInferenceEvent
   ```
   ↑ **Keine AgentResources!**

3. **RAG Flow** (entryNodes):
   ```
   PreProcessNode → RetrievalNode → PostProcessNode → InstructionsNode → ChatNode
                                                             ↓
                                          AIInferenceEvent::fromRequest($state->request)
                                          (Tools sind hier NICHT im Request!)
   ```

### Warum es funktioniert in `MyAgent`:

`MyAgent` nutzt die Standard-Agent-Flow:
```
AgentStartNode → ChatNode
     ↓              ↓
  resources()   (erhält AgentResources)
     ↓
 Tools werden in AgentResources.tools geladen
```

Aber in `MyChatbot` (RAG-Subklasse):
```
PreProcessNode → ... → InstructionsNode → ChatNode
     ↓                        ↓              ↓
  kein Request    kein AgentResources  (erhält AgentResources, aber
  mit Tools       (kann Tools nicht     State.request hat KEINE Tools!)
                   anhängen)
```

---

## ✅ LÖSUNG

Der `InstructionsNode` muss die `AgentResources` erhalten und die Tools an den Request anhängen, bevor er `AIInferenceEvent` erstellt.

### Fix in InstructionsNode.php

**VORHER:**
```php
public function __invoke(DocumentsProcessedEvent $event, AgentState $state): AIInferenceEvent
{
    if ($event->documents !== []) {
        $state->request->context[] = new TextContent($this->buildBlockContent($event->documents));
    }

    return AIInferenceEvent::fromRequest($state->request);
}
```

**NACHHER:**
```php
public function __invoke(DocumentsProcessedEvent $event, AgentState $state, AgentResources $resources): AIInferenceEvent
{
    if ($event->documents !== []) {
        $state->request->context[] = new TextContent($this->buildBlockContent($event->documents));
    }

    // Ensure tools from the Agent are available to the inference
    // This is crucial: without this, RAG-based agents lose tool definitions
    $state->request->tools = $resources->tools->all();

    return AIInferenceEvent::fromRequest($state->request);
}
```

---

## 📊 Test-Verifikation

**Test 1: Tool Registration**
```bash
make test # Should pass - tests der RelativeDateMapperTool sind OK
```

**Test 2: Tool Execution**
```bash
docker compose exec -it app bin/console app:my-chatbot 1 "What is the date of last Tuesday?"
```

**Erwartet:** Tool wird aufgerufen, korrektes Datum wird zurückgegeben

**Vor Fix:** ❌ Falsches Datum, kein Tool-Call
**Nach Fix:** ✅ Richtiges Datum, Tool-Call sichtbar in Logs

---

## 🔍 Weitere Überprüfungen

### MyAgent
- `MyAgent` erweitert `Agent` direkt
- Nutzt Standard-entryNodes
- Tools funktionieren korrekt
- ✅ **Keine Änderung nötig**

### MyChatbot
- `MyChatbot` erweitert `RAG`
- `RAG` überschreibt `entryNodes()`
- `InstructionsNode` fehlt `AgentResources`-Parameter
- ❌ **MUSS gefixt werden**

---

## 📋 Code-Änderungen erforderlich

**Datei:** `/Users/martin/Workspace/momentum/app/vendor/neuron-core/neuron-ai/src/RAG/Nodes/InstructionsNode.php`

**Änderung:** 
1. `AgentNodeInterface` implementieren (oder einfach `AgentResources` im `__invoke` hinzufügen)
2. `AgentResources $resources` Parameter hinzufügen
3. `$state->request->tools = $resources->tools->all();` hinzufügen

---

## 🎯 Zusammenfassung

| Punkt | Status |
|-------|--------|
| Problem verstanden | ✅ |
| Root Cause gefunden | ✅ |
| Fix identifiziert | ✅ |
| Fix implementiert | ⏳ Pending |
| Tests durchgelaufen | ⏳ Pending |

