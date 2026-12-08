# RelativeDateMapperTool Integration in MyAgent

Diese Dokumentation beschreibt, wie das `RelativeDateMapperTool` in deinen MyAgent integriert wurde.

## Was wurde geändert?

### 1. **RelativeDateMapperTool.php** – Von statischer Klasse zu NeuronAI Tool

**Vorher:** Das Tool war eine statische Utility-Klasse
```php
public static function parse(string $relativeInput, ?string $currentDate = null): string
```

**Nachher:** Das Tool ist jetzt eine echte `NeuronAI\Tools\Tool`-Implementierung
```php
class RelativeDateMapperTool extends Tool
{
    protected string $name = 'relative_date_mapper';
    protected ?string $description = '...';
    
    protected function properties(): array { ... }
    public function __invoke(string $relative_input, ?string $current_date = null): string { ... }
}
```

**Warum?** 
- NeuronAI erkennt nur echte `ToolInterface`-Implementierungen
- Das Tool kann jetzt vom LLM automatisch erkannt und aufgerufen werden
- Input-Validierung und Fehlerbehandlung erfolgt durch das Framework

### 2. **MyAgent.php** – Tool-Registrierung

Das `RelativeDateMapperTool` wurde in der `tools()` Methode registriert:

```php
protected function tools(): array
{
    return [
        new RelativeDateMapperTool(),
    ];
}
```

**Wirkung:**
- Der Agent hat jetzt Zugriff auf das RelativeDateMapperTool
- Das LLM kann das Tool nutzen, wenn es Datumsausdrücke parsen muss
- Alle Parameter werden automatisch von NeuronAI validiert

### 3. **RelativeDateMapperToolTest.php** – Umfassende Tests

11 Tests wurden hinzugefügt, um alle Funktionen zu validieren:
- ✅ "yesterday" parsing
- ✅ "last tuesday" parsing
- ✅ "3 days ago" parsing
- ✅ "next monday" parsing
- ✅ Relative Offset-Notation (+1 week, -2 weeks)
- ✅ Case-insensitivity
- ✅ Whitespace-Trimming
- ✅ Error handling
- ✅ Required parameter validation

## Wie nutzt der Agent das Tool?

Wenn ein Nutzer eine Frage mit Datumsangaben stellt, z.B.:
```
"Wie war meine Leistung gestern?"
"Zeige mir meine Aktivitäten von den letzten 3 Tagen"
"Was geschah letzten Dienstag?"
```

Der Agent wird:

1. **Erkennen**, dass eine Datumsangabe parst werden muss
2. **RelativeDateMapperTool aufrufen** mit:
   - `relative_input`: "yesterday" / "3 days ago" / "last tuesday"
   - `current_date`: Optional – das heutige Datum für Kontextkonsistenz
3. **Das Ergebnis nutzen** als konkrete Datumsangabe für die weitere Verarbeitung

## Beispiel in der Praxis

```bash
# Das Tool testen
docker compose exec -it app bin/console app:my-agent "Wie war meine Leistung von letzten Freitag?"
```

Das Tool wird vom Agent genutzt, um "letzten Freitag" in "2024-11-01" (oder das jeweilige Datum) zu konvertieren.

## Tool-Metadaten

| Eigenschaft | Wert |
|---|---|
| **Name** | `relative_date_mapper` |
| **Beschreibung** | Konvertiert englische Datumsausdrücke (z.B. "yesterday", "last tuesday", "3 days ago") in ISO-Format (YYYY-MM-DD) |
| **Parameter 1** | `relative_input` (erforderlich, STRING) – Der Datumsausdruck des Nutzers |
| **Parameter 2** | `current_date` (optional, STRING) – Anker-Datum für Konsistenz (YYYY-MM-DD Format) |
| **Rückgabewert** | STRING – Konkretes Datum (YYYY-MM-DD) oder Fehlermeldung |

## Unterstützte Ausdrücke

Das Tool nutzt PHPs `DateTime::modify()`, das folgende Formate unterstützt:

- **Allgemeine Ausdrücke**: "yesterday", "today", "tomorrow", "now"
- **Wochentage**: "last tuesday", "next monday", "this friday"
- **Relative Offsets**: "+3 days", "-2 weeks", "+1 month", "-6 hours"
- **Kombinationen**: "last tuesday +3 days"

## Fehlerbehandlung

Das Tool gibt aussagekräftige Fehlermeldungen zurück:

```
Could not parse date expression: "invalid-gibberish" is not a valid relative date.
```

```
Parsing error: Invalid date string
```

Diese Meldungen werden dem Agent angezeigt, damit er reagieren kann.

## QA-Status

✅ **Alle Checks bestanden:**
- Einheit-Tests: 119/119 ✅
- Statische Analyse (PHPStan Level 8): ✅
- Code-Stil (Symfony Standard): ✅
- Architektur-Validierung (Deptrac): ✅

## Nächste Schritte

### Für erweiterte Funktionalität:
1. **Mehrsprachigkeit**: Tool anpassen, um auch andere Sprachen zu parsen (z.B. Deutsche Ausdrücke wie "gestern", "letzte Woche")
2. **Timezones**: Parameter für Zeitzone-Handling hinzufügen
3. **Formatierungsoptionen**: Custom Output-Format ermöglichen
4. **Caching**: Häufig angeforderte Umwandlungen cachen

### Für LLM-Integration:
1. **Modell auswählen**, das Tools unterstützt (z.B. Claude, GPT-4, Llama 2 70B mit Tool-Support)
2. **SystemPrompt erweitern** mit Guidelines für wann das Tool genutzt werden soll
3. **Tool-Approval** configurieren, falls nötig

## Troubleshooting

**Problem: "Model does not support tools"**
→ Das LLM-Modell (z.B. Ollama Llama3) unterstützt Tool-Calling nicht.
→ Lösung: Ein anderes Modell verwenden (Claude, GPT-4, etc.)

**Problem: Tool wird nicht aufgerufen**
→ Das LLM erkennt möglicherweise nicht, dass eine Datumsangabe parst werden muss.
→ Lösung: SystemPrompt anpassen mit expliziten Guidelines

**Problem: Falsches Datum zurückgegeben**
→ Das `current_date` Parameter möglicherweise nicht gesetzt.
→ Lösung: Explizit das heutige Datum im Tool-Aufruf angeben

## Code-Struktur

```
app/src/
├── AI/
│   ├── Tools/
│   │   └── RelativeDateMapperTool.php  ← Tool-Implementierung
│   └── RAG/
│       └── MyAgent.php  ← Tool-Registrierung
└── 
app/tests/
└── Unit/
    └── RelativeDateMapperToolTest.php  ← Tests
```

## Weitere Ressourcen

- NeuronAI Tools Dokumentation: `/app/vendor/neuron-core/neuron-ai/src/Tools/AGENTS.md`
- NeuronAI Agent Guide: `/app/vendor/neuron-core/neuron-ai/AGENTS.md`
- PHP DateTime Modify: https://www.php.net/manual/en/datetime.modify.php
