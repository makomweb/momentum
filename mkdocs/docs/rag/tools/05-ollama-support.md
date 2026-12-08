# Ollama Modelle mit Tool-Calling Support

## 🛠️ Empfohlene Modelle mit Tools

| Modell | Größe | Tools | Hinweise |
|---|---|---|---|
| **Llama 3.1** | 8B, 70B, 405B | ✅ | Meta's neuestes Modell, **bestes Preis-/Leistungs-Verhältnis** |
| **Llama 3.2** | 1B, 3B | ✅ | Kompakt, gut für Edge-Geräte |
| **DeepSeek-R1** | 7B, 8B, 14B, 32B, 70B | ✅ | Reasoning + Tools, sehr stark |
| **Qwen2.5** | 7B, 14B, 32B, 72B | ✅ | Alibaba, ausgezeichnete Performance |
| **Qwen3** | 8B, 14B, 32B, 235B | ✅ | Neueste Generation |
| **Qwen3.5** | 2B, 4B, 9B, 27B, 35B, 122B | ✅ | Noch neuer, multimodal |
| **Mistral** | 7B | ✅ | Leichtgewicht, schnell |
| **Gemma4** | 12B, 26B, 31B | ✅ | Google, neueste Version |
| **GPT-OSS** | 20B, 120B | ✅ | OpenAI's Open-Weight Modelle |

## ❌ KEINE Tools (benutzen nicht!)

| Modell | Grund |
|---|---|
| Llama 3 (alt) | Veraltet, kein Tool-Support |
| Mistral (alt) | Zu alt für Tool-Support |
| Phi3 | Zu klein für komplexe Tasks |
| Gemma2 | Keine Tool-Support Implementierung |

---

## 🚀 Meine TOP 3 Empfehlungen für dein Projekt

### 1️⃣ **Llama 3.1 70B** (BEST)
```bash
ollama pull llama3.1:70b
```
- ✅ Beste Tool-Performance
- ✅ Ausgezeichnete Qualität
- ✅ Gut für Produktions-Use Cases
- ⚠️ Benötigt ~42GB VRAM

**Für MyAgent perfekt!**

---

### 2️⃣ **Llama 3.1 8B** (Leichtgewicht)
```bash
ollama pull llama3.1:8b
```
- ✅ Tool-Support
- ✅ Nur ~4.7GB
- ✅ Schnell, gut für Development
- ⚠️ Weniger Qualität als 70B

**Gut für Testen/Development**

---

### 3️⃣ **DeepSeek-R1 7B** (Reasoning)
```bash
ollama pull deepseek-r1:7b
```
- ✅ Tool-Support + Reasoning
- ✅ Gut für komplexe Probleme
- ✅ Nur ~4.7GB
- ✅ Sehr smart

**Für intelligentere Entscheidungen**

---

## 📊 Vergleich: Tool-Support je Größe

### Kleine Modelle (3-8B)
- Llama 3.1 8B ✅
- Llama 3.2 3B ✅
- Qwen2.5 7B ✅
- Mistral 7B ✅

### Mittlere Modelle (14-32B)
- Llama 3.1 70B (nächste Kategorie)
- DeepSeek-R1 32B ✅
- Qwen2.5 32B ✅
- Qwen3 32B ✅

### Große Modelle (70B+)
- Llama 3.1 70B ✅ (EMPFOHLEN)
- DeepSeek-R1 70B ✅
- Qwen2.5 72B ✅
- Qwen3 235B ✅

---

## 🔧 Wie du das Modell konfigurierst

**In deinem Projekt:**

```php
// app/src/AI/Config.php oder .env

OLLAMA_MODEL=llama3.1:70b
// oder
OLLAMA_MODEL=deepseek-r1:7b
```

Dann ist der Agent sofort einsatzbereit mit Tool-Support!

---

## ⚡ Performance-Erwartungen

| Modell | Größe | VRAM | Speed | Qualität |
|---|---|---|---|---|
| Llama 3.1 8B | 4.7GB | ~6GB | ⚡⚡⚡ | ⭐⭐⭐ |
| Mistral 7B | 3.8GB | ~5GB | ⚡⚡⚡ | ⭐⭐⭐ |
| Llama 3.1 70B | 42GB | ~46GB | ⚡⚡ | ⭐⭐⭐⭐⭐ |
| DeepSeek-R1 7B | 4.7GB | ~6GB | ⚡⚡ | ⭐⭐⭐⭐ |

---

## 🎯 Empfehlung nach Use-Case

### Für dein MyAgent (Strava Running Data):

**Development:** 
```bash
ollama pull llama3.1:8b
```
Schnell testen, sparen Sie Ressourcen

**Production:**
```bash
ollama pull llama3.1:70b
```
Beste Qualität und Tool-Verstehen

**Mit Reasoning (intelligente Analysen):**
```bash
ollama pull deepseek-r1:32b
```
Gut für komplexe Trainings-Fragen

---

## 📝 Quick-Start mit Llama 3.1 70B

```bash
# 1. Modell pullen
ollama pull llama3.1:70b

# 2. MyAgent testen
docker compose exec -it app bin/console app:my-agent \
  "Wie war meine Performance gestern?"

# 3. Tool wird automatisch genutzt! 🎉
```

---

## ⚠️ Wichtig!

- **Ollama ohne Tool-Support** = RelativeDateMapperTool funktioniert nicht
- **Mit Tool-Support** = Agent kann automatisch Tool aufrufen
- Alle oben empfohlenen Modelle ✅ unterstützen Tools

