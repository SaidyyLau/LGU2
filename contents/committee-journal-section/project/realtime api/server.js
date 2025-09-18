import WebSocket from "ws";
import fetch from "node-fetch";
import dotenv from "dotenv";
import mic from "mic"; // New import for microphone input

// Load environment variables from the .env file
dotenv.config();

// The OPENAI_API_KEY is now correctly read from the environment
const OPENAI_API_KEY = process.env.OPENAI_API_KEY;

// The Realtime API endpoint for generating ephemeral client secrets
const SECRET_ENDPOINT = "https://api.openai.com/v1/realtime/client_secrets";
// The specific model for real-time transcription
const TRANSCRIPTION_MODEL = "gpt-4o-transcribe"; 

// --- Get Ephemeral Client Secret ---
async function getClientSecret() {
  if (!OPENAI_API_KEY) {
    console.error("🚨 API Key not found. Please make sure you have a .env file with OPENAI_API_KEY=<your_key>.");
    process.exit(1);
  }

  console.log("🛠️ Requesting ephemeral client secret...");
  try {
    const response = await fetch(SECRET_ENDPOINT, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        "Authorization": `Bearer ${OPENAI_API_KEY}`,
        "OpenAI-Beta": "realtime=v1"
      },
      body: JSON.stringify({
        session: {
          type: "transcription",
        },
      }),
    });

    if (!response.ok) {
      const errorText = await response.text();
      throw new Error(`Failed to get client secret: ${response.status} ${response.statusText} - ${errorText}`);
    }

    const data = await response.json();
    return data.client_secret;
  } catch (error) {
    console.error("🚨 Error fetching client secret:", error.message);
    process.exit(1);
  }
}

// --- Connect to Realtime WebSocket ---
function connectToRealtime(clientSecret) {
  const ws = new WebSocket(`wss://api.openai.com/v1/realtime?model=${TRANSCRIPTION_MODEL}`, {
    headers: {
      "Authorization": `Bearer ${clientSecret}`,
      "OpenAI-Beta": "realtime=v1",
    },
  });

  ws.on("open", function open() {
    console.log("🟢 Connected to OpenAI Realtime API server.");

    // --- Configure session ---
    const sessionUpdateEvent = {
      type: "session.update",
      session: {
        model: TRANSCRIPTION_MODEL,
        input_audio_transcription: { enabled: true },
        input_audio_format: {
          type: "pcm16",
          sample_rate: 16000,
        },
        turn_detection: { type: "server_vad" },
      },
    };

    ws.send(JSON.stringify(sessionUpdateEvent));
    console.log("➡️ Sent session.update for transcription.");

    // --- Setup mic stream ---
    const micInstance = mic({
      rate: "16000",
      channels: "1",
      bitwidth: "16",
      encoding: "signed-integer",
      device: "default", // system default mic
    });

    const micInputStream = micInstance.getAudioStream();

    micInputStream.on("data", (data) => {
      if (ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({
          type: "input_audio_buffer.append",
          audio: data.toString("base64"),
        }));
      }
    });

    micInputStream.on("error", (err) => {
      console.error("🚨 Mic error:", err);
    });

    micInputStream.on("silence", () => {
      console.log("🤫 Silence detected...");
    });

    // Start capturing audio
    micInstance.start();
    console.log("🎤 Mic recording started... (speak now)");

    // Commit buffer after 10s (for demo, you can adjust)
    setTimeout(() => {
      if (ws.readyState === WebSocket.OPEN) {
        ws.send(JSON.stringify({ type: "input_audio_buffer.commit" }));
        console.log("➡️ Sent input_audio_buffer.commit (end of speech).");
      }
    }, 10000);
  });

  // --- Handle messages ---
  ws.on("message", function incoming(data) {
    const message = JSON.parse(data.toString());
    const type = message.type;

    if (type === "conversation.item.input_audio_transcription.delta") {
      process.stdout.write(`LIVE TRANSCRIPT: ${message.delta.text}\r`);
    } else if (type === "conversation.item.input_audio_transcription.completed") {
      console.log(`\n\n✅ FINAL TRANSCRIPT: ${message.item.content[0].text}`);
    } else if (type.includes("error")) {
      console.error("\n❌ API Error:", message);
    }
  });

  ws.on("close", (code, reason) => {
    console.log(`\n🛑 Disconnected from server. Code: ${code}. Reason: ${reason.toString()}`);
  });

  ws.on("error", (err) => {
    console.error("\n🚨 WebSocket Error:", err.message);
  });
}

// --- Main ---
async function main() {
  const clientSecret = await getClientSecret();
  connectToRealtime(clientSecret);
}

main();
