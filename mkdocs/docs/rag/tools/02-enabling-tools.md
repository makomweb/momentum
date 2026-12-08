# Wie du Tool-Support in deinem MyAgent aktivierst

## 🎯 Das Problem

Du verwendest derzeit **Ollama Llama 3**, das **keine Tools unterstützt**.
Das RelativeDateMapperTool funktioniert daher nicht automatisch.

**Fehler-Meldung:**
```
HTTP 400 error during POST http://host.docker.internal:11434/api/chat:
{"error":"registry.ollama.ai/library/llama3:latest does not support tools"}
```

## ✅ Die Lösung

Wechsle zu einem Modell, das **Tool-Calling unterstützt**.

---

## 🚀 Quick-Start (5 Minuten)

### Schritt 1: Modell wählen

**Für Development (schnell & sparsam):**
```bash
ollama pull llama3.1:8b
```

**Für Production (beste Qualität):**
```bash
ollama pull llama3.1:70b
```

### Schritt 2: Modell in deinem Projekt konfigurieren

Öffne `.env` oder `app/config/.env`:

**VORHER:**
```env
OLLAMA_MODEL=llama3:latest
```

**NACHHER:**
```env
OLLAMA_MODEL=llama3.1:8b
# oder
OLLAMA_MODEL=llama3.1:70b
```

### Schritt 3: Container neu starten

```bash
make down
make up
```

### Schritt 4: Testen

```bash
docker compose exec -it app bin/console app:my-agent \
  "Wie war meine Performance gestern?"
```

**Resultat:** 🎉 Tool wird automatisch genutzt!

---

## 📋 Welches Modell passt zu dir?

### 🟢 Willst du schnell testen?
```bash
ollama pull llama3.1:8b
```
- Schnell (< 2 Sekunden pro Antwort)
- Klein (~4.7GB)
- Tool-Support ✅
- Gut genug für Development

### 🔵 Brauchst du die beste Qualität?
```bash
ollama pull llama3.1:70b
```
- Höchste Qualität
- Tool-Support ✅
- Benötigt ~46GB RAM
- Ideal für Production

### 🟡 Brauchst du Reasoning für intelligente Analysen?
```bash
ollama pull deepseek-r1:7b
```
- Tool-Support ✅
- Reasoning + Tools
- Klein (~4.7GB)
- Sehr smart

---

## 🔍 Modell-Download Übersicht

| Modell | Größe | Download | Zeit |
|---|---|---|---|
| llama3.1:8b | 4.7 GB | ~1-2 Min | Schnell |
| llama3.1:70b | 42 GB | ~10-15 Min | Länger |
| deepseek-r1:7b | 4.7 GB | ~1-2 Min | Schnell |
| mistral:7b | 3.8 GB | ~1 Min | Sehr schnell |

---

## 📝 Konfiguration in deinem Projekt

### Option 1: Via .env (empfohlen)

```bash
# .env oder app/.env
OLLAMA_MODEL=llama3.1:8b
OLLAMA_API_ENDPOINT=http://host.docker.internal:11434
```

### Option 2: Direkt im Code

```php
// app/src/AI/Config.php
public string $llm = 'llama3.1:8b';
```

### Option 3: Docker Compose

```yaml
# docker-compose.yaml
environment:
  OLLAMA_MODEL: llama3.1:8b
```

---

## 🧪 Testen ob's funktioniert

### Test 1: Modell ist verfügbar

```bash
docker compose exec -it app bin/console config:dump

# Oder:
docker compose exec -it app php -r "
  require 'vendor/autoload.php';
  \$config = new App\AI\Config();
  echo 'Modell: ' . \$config->llm . PHP_EOL;
"
```

### Test 2: Tool wird erkannt

```bash
docker compose exec -it app php -r "
  require 'vendor/autoload.php';
  \$tool = new App\AI\Tools\RelativeDateMapperTool();
  echo 'Tool Name: ' . \$tool->getName() . PHP_EOL;
"
```

### Test 3: Agent kann Tool nutzen

```bash
docker compose exec -it app bin/console app:my-agent "Was war gestern?"
```

**Erwartet:**
- ✅ Keine Fehler-Meldung
- ✅ Tool wird aufgerufen (ggf. im Debug-Output sichtbar)
- ✅ Agent antwortet mit konkretem Datum

---

## 🐛 Troubleshooting

### Problem: "HTTP 400 error... does not support tools"

**Ursache:** Du verwendest immer noch ein altes Modell ohne Tool-Support.

**Lösung:**
1. `ollama pull llama3.1:8b` (oder ein anderes von oben)
2. .env aktualisieren
3. Container neu starten

### Problem: Modell lädt nicht herunter

**Lösung:**
```bash
# Ollama neu starten
docker compose restart ollama

# Oder komplett neu:
docker compose down
docker volume rm momentum_ollama_data
docker compose up -d
```

### Problem: Container braucht zu viel RAM

**Lösung:** Kleineres Modell nutzen
```bash
ollama pull llama3.1:8b  # Statt 70b
# oder
ollama pull mistral:7b
```

### Problem: Tool wird nicht aufgerufen

**Lösung:**
1. Überprüfe, ob das Modell Tool-Support hat (siehe Tabelle oben)
2. SystemPrompt anpassen (siehe unten)

---

## 💡 SystemPrompt für besseres Tool-Calling

Wenn das Tool nicht aufgerufen wird, kannst du den SystemPrompt verbessern:

```php
// app/src/AI/RAG/MyAgent.php
protected function instructions(): string
{
    return (string) new SystemPrompt(
        background: [
            'You are a friendly AI Agent for analyzing running activities.',
            'When users mention relative dates like "yesterday", "last week", "3 days ago",',
            'ALWAYS use the relative_date_mapper tool to convert them to exact dates (YYYY-MM-DD).',
            'This ensures consistent and accurate date handling.',
        ],
    );
}
```

---

## 📚 Weitere Modelle

Siehe `OLLAMA_TOOLS_SUPPORT.md` für eine komplette Liste aller verfügbaren Modelle mit Tool-Support.

---

## ✅ Fertig!

Sobald du ein Tool-fähiges Modell konfiguriert hast:

1. ✅ RelativeDateMapperTool funktioniert automatisch
2. ✅ Agent versteht Datumsangaben
3. ✅ Queries sind präzise und korrekt

Viel Erfolg! 🚀
