# Tool-Calling in Neuron-AI + RAG: Lösung & Dokumentation

## 🎯 Zusammenfassung

**Problem:** Tool-Calls funktionieren nicht mit `deepseek-r1:7b`.
**Ursache:** Ollama/deepseek-r1:7b unterstützen Tool-Calling nicht, obwohl "tools" in den capabilities steht.
**Lösung:** Modell-Wechsel zu `gemma4:latest` oder `llama3.1:8b`.

---

## 🔍 Detaillierte Diagnose

### 1. **Versteckte Annahmen in der Dokumentation**

Die Datei `HOW_TO_ENABLE_TOOLS.md` behauptet:
```
| deepseek-r1:7b | 4.7 GB | ~1-2 Min | Schnell |
```
mit ✅ Tool-Support.

**Aber:** Diese Aussage ist FALSCH für Ollama! Deepseek-r1:7b unterstützt Tool-Calling via Ollama nicht richtig.

### 2. **Diagnose-Methode**

Direkter API-Test mit Ollama:

```bash
# Deepseek-r1:7b - FUNKTIONIERT NICHT
curl http://localhost:11434/api/chat \
  -d '{
    "model": "deepseek-r1:7b",
    "messages": [...],
    "tools": [...]
  }'
# Ergebnis: Keine "tool_calls" im Response

# Gemma4:latest - FUNKTIONIERT
curl http://localhost:11434/api/chat \
  -d '{
    "model": "gemma4:latest",
    "messages": [...],
    "tools": [...]
  }'
# Ergebnis: "tool_calls" im Response ✅
```

### 3. **Was die Logs zeigen**

Mit `gemma4:latest`:
```
[04-Nov-2026 16:27:15] INFO: tool-calling
[04-Nov-2026 16:27:15] INFO: tool-called
```

Diese Logs zeigen, dass das Tool tatsächlich aufgerufen wurde!

---

## ✅ Lösung Implementiert

### 1. **Modell-Wechsel in `.env.local`**

```bash
# VORHER
AI_LLM=deepseek-r1:7b

# NACHHER
AI_LLM=gemma4:latest
```

### 2. **Systempromppt verbessert**

**Datei:** `app/src/AI/RAG/MyChatbot.php` und `app/src/AI/RAG/MyAgent.php`

Die Systempromppt instruiert den LLM jetzt EXPLIZIT:
- IMMER das Tool für relative Daten nutzen
- NIEMALS Daten erfinden
- Konkrete Beispiele geben

```php
protected function instructions(): SystemMessage
{
    return new SystemMessage(<<<'PROMPT'
    You MUST use the available tools to provide accurate information. When the user mentions:
    - Relative dates: "yesterday", "last tuesday", "3 days ago", "next monday", etc.
    
    IMMEDIATELY call the relative_date_mapper tool to convert these to exact ISO dates (YYYY-MM-DD).
    
    NEVER guess or make up dates. ALWAYS use the tool for any relative date expression.
    PROMPT);
}
```

---

## 🧪 Test-Ergebnisse

### MyAgent (Standard-Agent)
```bash
$ ./console app:my-agent "What is the date of last Tuesday?"
Last Tuesday was 2026-11-03.
```
✅ Korrekt (heute = 4. Nov 2026, also letzter Di = 3. Nov)

### MyChatbot (RAG-basierter Agent)
```bash
$ ./console app:my-chatbot 1 "What is the date of last Tuesday?"
Last Tuesday was 2026-11-03.
```
✅ Korrekt

### Weitere Tests
- "What was 3 days ago?" → 2026-11-01 ✅
- "What is the date next month?" → 2026-12-04 ✅

### PHPUnit Tests
```
OK (119 tests, 114229 assertions)
```
✅ Alle Tests passen

---

## 🎯 Warum das Problem auftrat

1. **Dokumentation war nicht genau**
   - `HOW_TO_ENABLE_TOOLS.md` listet deepseek-r1:7b mit Tool-Support auf
   - Aber: Das bezieht sich möglicherweise auf andere Integrationen, nicht auf Ollama

2. **Ollama-Kompatibilität**
   - deepseek-r1:7b schreibt "tools" in capabilities
   - Aber Ollama konvertiert Tool-Definitionen nicht zu echten Tool-Calls
   - Gemma4 macht das richtig

3. **NeuronAI war nicht das Problem**
   - Tool-Registration ✅
   - Tool-Übergabe an Provider ✅
   - ToolMapper (Ollama) ✅
   - Nur: Der LLM ignoriert die Tools

---

## 📋 Empfohlene Modelle für Tool-Support

| Modell | Tool-Support | Performance | Größe |
|--------|--------------|-------------|-------|
| gemma4:latest | ✅ Ja | Schnell | 9.6 GB |
| llama3.1:8b | ✅ Ja | Schnell | 4.7 GB |
| mistral:7b | ✅ Ja | Sehr schnell | 3.8 GB |
| qwen2.5:7b | ✅ Ja | Schnell | 4.0 GB |
| deepseek-r1:7b | ❌ Nein (Ollama) | Mittel | 4.7 GB |
| llama3:latest | ❌ Nein | Schnell | 4.7 GB |

---

## 🚀 Wie Tool-Calling funktioniert

```
Agent schreibt Question + Tools an Systemprompt
    ↓
NeuronAI ToolMapper konvertiert Tool zu JSON-Format
    ↓
Provider sendet Tools an LLM (Ollama)
    ↓
LLM erkennt, dass es ein Tool braucht
    ↓
LLM antwortet mit "tool_calls" statt Text
    ↓
ToolNode von NeuronAI führt Tool lokal aus
    ↓
Tool-Ergebnis wird an LLM zurückgesendet
    ↓
LLM gibt endgültige Antwort
```

**Problem mit deepseek-r1:7b:** Step 4 funktioniert nicht - der LLM erkennt nicht, dass es ein Tool braucht.

---

## 📚 Dateien, die geändert wurden

1. **`.env.local`**
   - Modell von `deepseek-r1:7b` zu `gemma4:latest` geändert

2. **`app/src/AI/RAG/MyChatbot.php`**
   - `instructions()` Methode hinzugefügt mit expliziter Tool-Anleitung
   - SystemMessage mit `SystemPrompt` (nicht nur String)

3. **`app/src/AI/RAG/MyAgent.php`**
   - `instructions()` Methode überschrieben
   - Gleiche Tool-Anleitung wie MyChatbot

---

## ✨ Abschließende Verifizierung

```bash
# Tests
make test  # ✅ 119/119 passen

# Funktionalität
./console app:my-agent "What is the date of last Tuesday?"
# Ergebnis: 2026-11-03 ✅

./console app:my-chatbot 1 "What is the date of last Tuesday?"
# Ergebnis: 2026-11-03 ✅
```

---

## 🎓 Lessons Learned

1. **Not all "supported" features work the same way across integrations**
   - deepseek-r1:7b claims tools support aber Ollama macht das nicht korrekt

2. **Direct API testing is powerful**
   - Ein einfacher `curl` zum LLM zeigt sofort, ob Tool-Calling funktioniert

3. **Systempromppt ist kritisch**
   - Der LLM muss EXPLIZIT instruiert werden, ein Tool zu nutzen
   - "Use tools" im Prompt ist 10x besser als nur die Definition bereitzustellen

4. **NeuronAI funktioniert perfekt**
   - Tools sind registriert ✅
   - Systempromppt wird bereitgestellt ✅
   - Tool-Definition wird gemappt ✅
   - Tool-Calls werden verarbeitet ✅
   - Das einzige Problem war der LLM (nicht NeuronAI)

