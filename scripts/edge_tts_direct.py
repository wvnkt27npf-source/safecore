#!/usr/bin/env python3
import sys
import asyncio
import json
import os

async def generate(text, voice, rate, output_path):
    import edge_tts

    max_retries = 3
    last_error = None

    for attempt in range(1, max_retries + 1):
        try:
            communicate = edge_tts.Communicate(text, voice, rate=rate)
            await communicate.save(output_path)

            if os.path.exists(output_path) and os.path.getsize(output_path) > 100:
                print(json.dumps({"success": True, "attempt": attempt}))
                return
            else:
                last_error = "Output file empty or too small"
        except Exception as e:
            last_error = str(e)

        if attempt < max_retries:
            await asyncio.sleep(attempt * 2)

    print(json.dumps({"success": False, "error": last_error, "attempts": max_retries}))

if __name__ == "__main__":
    if len(sys.argv) < 5:
        print(json.dumps({"success": False, "error": "Usage: edge_tts_direct.py <voice> <rate> <output_path> <text_file>"}))
        sys.exit(1)

    voice = sys.argv[1]
    rate = sys.argv[2]
    output_path = sys.argv[3]
    text_file = sys.argv[4]

    try:
        with open(text_file, 'r', encoding='utf-8') as f:
            text = f.read().strip()
    except Exception as e:
        print(json.dumps({"success": False, "error": f"Cannot read text file: {str(e)}"}))
        sys.exit(1)

    if not text:
        print(json.dumps({"success": False, "error": "No text in file"}))
        sys.exit(1)

    loop = asyncio.get_event_loop()
    loop.run_until_complete(generate(text, voice, rate, output_path))
