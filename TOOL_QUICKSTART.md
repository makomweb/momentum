# Quick-Start: RelativeDateMapperTool mit MyAgent

## Schritt-für-Schritt Setup (bereits erledigt)

### ✅ Was wurde gemacht:

1. **RelativeDateMapperTool umgeschrieben** 
   - Von statischer Klasse → echtes NeuronAI Tool
   - File: `app/src/AI/Tools/RelativeDateMapperTool.php`

2. **In MyAgent registriert**
   - File: `app/src/AI/RAG/MyAgent.php`
   - Tool wird automatisch vom Agent verfügbar gemacht

3. **Vollständige Tests hinzugefügt**
   - File: `app/tests/Unit/RelativeDateMapperToolTest.php`
   - 11 Tests für alle Szenarien
   - **Status: ✅ Alle Tests bestanden**

## Verwendung im Code

### Direkt aufrufen (Backward-Compatibility):

```php
// Noch immer möglich - jetzt intern ein NeuronAI Tool
use App\AI\Tools\RelativeDateMapperTool;

$tool = new RelativeDateMapperTool();
$tool->setInputs([
    'relative_input' => 'yesterday',
    'current_date' => '2024-11-04'
]);
$tool->execute();
$result = $tool->getResult(); // "2024-11-03"
```

### Via Agent (das eigentliche Ziel):

Der Agent nutzt das Tool automatisch wenn nötig:

```bash
docker compose exec -it app bin/console app:my-agent "Was war gestern los?"
```

Der Agent wird:
1. Die Frage erkennen, dass "gestern" geparst werden muss
2. Automatisch `RelativeDateMapperTool` aufrufen
3. "2024-11-03" zurückbekommen
4. Mit diesem Datum die Frage beantworten

## Tool-Signature

```php
public function __invoke(
    string $relative_input,          // z.B. "yesterday", "3 days ago"
    ?string $current_date = null     // Optional: YYYY-MM-DD (default: today)
): string                            // Rückgabe: YYYY-MM-DD oder Error-Message
```

## Beispiele für unterstützte Inputs

| Input | Basis-Datum | Output |
|---|---|---|
| `"yesterday"` | 2024-11-04 | 2024-11-03 |
| `"tomorrow"` | 2024-11-04 | 2024-11-05 |
| `"3 days ago"` | 2024-11-04 | 2024-11-01 |
| `"last tuesday"` | 2024-11-04 | 2024-10-29 |
| `"next monday"` | 2024-11-04 | 2024-11-11 |
| `"+1 week"` | 2024-11-04 | 2024-11-11 |
| `"-2 weeks"` | 2024-11-04 | 2024-10-21 |

## QA-Status

```bash
make qa
```

**Ergebnis:**
- ✅ Tests: 119/119 bestanden
- ✅ Statische Analyse: 0 Fehler
- ✅ Code-Stil: Bestanden
- ✅ Architektur: Bestanden

## Weitere Tools hinzufügen

Wenn du weitere Tools hinzufügen möchtest, folge diesem Pattern:

1. **Tool erstellen** in `app/src/AI/Tools/MyNewTool.php`:
   ```php
   class MyNewTool extends Tool {
       protected string $name = 'my_new_tool';
       protected function properties(): array { ... }
       public function __invoke(...): string { ... }
   }
   ```

2. **In MyAgent registrieren**:
   ```php
   protected function tools(): array {
       return [
           new RelativeDateMapperTool(),
           new MyNewTool(),  // ← Neu!
       ];
   }
   ```

3. **Tests schreiben** in `app/tests/Unit/MyNewToolTest.php`

4. **QA durchführen**:
   ```bash
   make qa
   ```

## Konfiguration des Agents

Falls du SystemPrompt oder Middleware anpassen möchtest:

**Datei:** `app/src/AI/RAG/MyAgent.php`

```php
protected function instructions(): string {
    return (string) new SystemPrompt(
        background: [
            'You are a friendly AI Agent.',
            'When users mention relative dates, use the relative_date_mapper tool.'
        ],
    );
}
```

## Häufige Fehler

### ❌ "Model does not support tools"
- Das Ollama-Modell (llama3) unterstützt Tools nicht
- **Lösung:** Ein Tool-fähiges Modell verwenden (Claude, GPT-4, etc.)

### ❌ "Tool not found"
- Tool wurde nicht in `tools()` registriert
- **Lösung:** `new RelativeDateMapperTool()` in `MyAgent::tools()` hinzufügen

### ❌ "Parameter validation failed"
- Ein erforderlicher Parameter fehlt
- **Lösung:** `relative_input` ist erforderlich, `current_date` ist optional

## Tests lokal ausführen

```bash
# Alle Tests
make test

# Nur RelativeDateMapperTool Tests
docker compose exec -it app bin/phpunit tests/Unit/RelativeDateMapperToolTest.php -v

# Mit detailliertem Output
docker compose exec -it app bin/phpunit tests/Unit/RelativeDateMapperToolTest.php --verbose
```

## Debugging

Um zu sehen, ob der Agent das Tool erkennt:

```bash
# Shell öffnen
docker compose exec -it app bash

# Tool direkt testen
cd /app
php -r "
require 'vendor/autoload.php';
\$tool = new App\AI\Tools\RelativeDateMapperTool();
echo 'Tool Name: ' . \$tool->getName() . \"\n\";
echo 'Properties: ' . count(\$tool->getProperties()) . \"\n\";
echo 'Description: ' . \$tool->getDescription() . \"\n\";
"
```

## Zusammenfassung

Das `RelativeDateMapperTool` ist jetzt:

✅ Ein echtes NeuronAI Tool  
✅ Im MyAgent registriert  
✅ Vollständig getestet  
✅ QA-validiert  
✅ Produktionsreif  

Der Agent kann damit automatisch relative Datumsangaben in konkrete Datumsangaben konvertieren.
