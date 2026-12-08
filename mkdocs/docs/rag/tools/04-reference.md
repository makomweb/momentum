# RelativeDateMapperTool - Technische Referenz

## Tool-Klasse

```php
namespace App\AI\Tools;

use NeuronAI\Tools\Tool;

class RelativeDateMapperTool extends Tool
```

## Tool-Metadaten

| Eigenschaft | Wert |
|---|---|
| **Framework** | NeuronAI (^4.1.12) |
| **Basis-Klasse** | `NeuronAI\Tools\Tool` |
| **Namespace** | `App\AI\Tools` |
| **Name** | `relative_date_mapper` |
| **Status** | Produktionsreif |

## Property-Definition

### relative_input (erforderlich)

```php
ToolProperty::make(
    name: 'relative_input',
    type: PropertyType::STRING,
    description: 'The user\'s relative date expression (e.g., "yesterday", "last friday", "3 days ago", "next monday")',
    required: true,
)
```

**Akzeptierte Werte:**
- Allgemein: `"yesterday"`, `"today"`, `"tomorrow"`, `"now"`
- Wochentage: `"last tuesday"`, `"next monday"`, `"this friday"`
- Offsets: `"+3 days"`, `"-2 weeks"`, `"+1 month"`
- Kombiniert: `"last tuesday +3 days"`

**Validierung:**
- Erforderlich (darf nicht null sein)
- String-Typ
- Wird zu Lowercase konvertiert
- Whitespace wird getrimmt

### current_date (optional)

```php
ToolProperty::make(
    name: 'current_date',
    type: PropertyType::STRING,
    description: 'The anchor/reference date (YYYY-MM-DD format). Defaults to today if not provided. Crucial for AI agent context to ensure consistency.',
    required: false,
)
```

**Format:** `YYYY-MM-DD` (z.B. `"2024-11-04"`)

**Default:** Wenn nicht angegeben → `new DateTime('now')`

**Zweck:** Anker-Punkt für relative Berechnungen. Besonders wichtig für konsistente Ergebnisse über mehrere Tool-Aufrufe.

## Rückgabewert

**Typ:** `string`

**Format bei Erfolg:** `YYYY-MM-DD` (z.B. `"2024-11-03"`)

**Format bei Fehler:** Aussagekräftige Fehlermeldung, z.B.:
- `"Could not parse date expression: \"invalid-gibberish\" is not a valid relative date."`
- `"Parsing error: Invalid date string"`

## Fehlerbehandlung

Das Tool gibt Fehler als Strings zurück (nicht als Exceptions):

```php
try {
    // Inner try-catch für DateTime::modify()
    try {
        $targetDate->modify($input);
    } catch (\Exception) {
        return 'Could not parse date expression: "'.$relative_input.'" is not a valid relative date.';
    }
    
    // Outer try-catch für DateTime Konstruktion
    return $targetDate->format('Y-m-d');
} catch (\Throwable $e) {
    return 'Parsing error: '.$e->getMessage();
}
```

Fehler werden als String zurückgegeben, damit der Agent damit umgehen kann.

## Input-Validierung

Die NeuronAI-Framework führt automatisch Validierung durch:

1. **Type Casting:** `relative_input` wird als STRING validiert
2. **Required Check:** `relative_input` ist erforderlich
3. **Optional Parameter:** `current_date` kann null sein
4. **Input Binding:** Validierung erfolgt durch `Tool::setInputs()`

Fehlerhafte Inputs führen zu `ToolOutput::error()` ohne `__invoke()` Aufruf.

## Verwendungsbeispiele

### Beispiel 1: Nur relative_input

```php
$tool = new RelativeDateMapperTool();
$tool->setInputs(['relative_input' => 'yesterday']);
$tool->execute();
echo $tool->getResult(); // "2024-11-03" (today - 1)
```

### Beispiel 2: Mit current_date

```php
$tool = new RelativeDateMapperTool();
$tool->setInputs([
    'relative_input' => 'last tuesday',
    'current_date' => '2024-11-04', // Basis-Datum: Montag
]);
$tool->execute();
echo $tool->getResult(); // "2024-10-29"
```

### Beispiel 3: Via Agent

```php
$agent = new MyAgent($adapter);
$response = $agent->stream(new UserMessage("What was the date 3 days ago?"));
// Agent erkennt, dass Tool nötig ist, und ruft es auf
// LLM erhält: "2024-11-01" (oder das aktuelle Datum -3)
```

## PHP DateTime Notation

Das Tool nutzt PHPs `DateTime::modify()` Syntax, die folgende Formate unterstützt:

### Zeit-Formate

```
"+6 hours"        Plus 6 Stunden
"-2 days"         Minus 2 Tage
"+3 weeks"        Plus 3 Wochen
"+1 month"        Plus 1 Monat
"+2 years"        Plus 2 Jahre
```

### Wochentag-Notation

```
"monday"          Nächster Montag (oder dieser, wenn heute)
"last monday"     Letzter Montag
"next monday"     Nächster Montag
"this wednesday"  Dieser Mittwoch
```

### Kombinationen

```
"last monday +3 days"     Letzter Montag + 3 Tage
"next friday -1 day"      Nächster Freitag - 1 Tag
```

## Integration in MyAgent

```php
class MyAgent extends Agent
{
    protected function tools(): array
    {
        return [
            new RelativeDateMapperTool(),  // Tool verfügbar
        ];
    }
}
```

Das Tool wird:
1. Vom Agent erkannt
2. LLM wird es in die Tool-Liste aufgenommen
3. LLM kann es aufrufen, wenn es Datumsangaben parst

## Konfiguration für LLM-Zugriff

Das Tool wird vom LLM mit folgender Definition bereitgestellt:

```json
{
  "type": "function",
  "function": {
    "name": "relative_date_mapper",
    "description": "Convert relative English date expressions...",
    "parameters": {
      "type": "object",
      "properties": {
        "relative_input": {
          "type": "string",
          "description": "The user's relative date expression..."
        },
        "current_date": {
          "type": "string",
          "description": "The anchor/reference date..."
        }
      },
      "required": ["relative_input"]
    }
  }
}
```

Diese Definition wird automatisch durch das NeuronAI-Framework aus der `Tool` Klasse generiert.

## Performance

- **Execution Zeit:** < 1ms pro Aufruf
- **Memory:** Minimal (nur DateTime-Objekte)
- **Error Recovery:** Graceful error messages (keine Exceptions)

## Abhängigkeiten

- PHP >= 8.4
- NeuronAI >= 4.1.12
- Keine zusätzlichen Packages erforderlich

## Thread-Safety

Das Tool ist thread-safe. Jeder Aufruf:
1. Klont die Basis-DateTime um Original nicht zu verändern
2. Hat keine shared mutable state
3. Kann parallel aufgerufen werden

## Erweiterbarkeit

Das Tool kann einfach erweitert werden:

```php
class ExtendedDateMapperTool extends RelativeDateMapperTool
{
    protected function properties(): array
    {
        return array_merge(parent::properties(), [
            ToolProperty::make(
                name: 'timezone',
                type: PropertyType::STRING,
                description: 'Timezone for date interpretation',
            ),
        ]);
    }

    public function __invoke(
        string $relative_input,
        ?string $current_date = null,
        ?string $timezone = null
    ): string {
        $tz = $timezone ? new DateTimeZone($timezone) : null;
        // ... extended logic
    }
}
```

## Testing

Siehe `tests/Unit/RelativeDateMapperToolTest.php` für:
- Unit Tests aller Szenarien
- Input-Validierung Tests
- Error Handling Tests
- Edge Cases

```bash
docker compose exec -it app bin/phpunit tests/Unit/RelativeDateMapperToolTest.php
```

## Kompatibilität

- ✅ NeuronAI 4.1.12+
- ✅ PHP 8.4+
- ✅ PHP 8.5+
- ✅ Symfony 8.1+
- ✅ Doctrine ORM 3.7+

## Lizenz

MIT (wie das Gesamtprojekt)
