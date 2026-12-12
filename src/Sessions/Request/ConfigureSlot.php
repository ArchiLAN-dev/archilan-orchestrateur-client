<?php

declare(strict_types=1);

namespace Archilan\OrchestratorClient\Sessions\Request;

use Archilan\OrchestratorClient\Sessions\Yaml\PlayerYaml;

final readonly class ConfigureSlot implements \JsonSerializable
{
    private function __construct(
        public string $apworldHash,
        private ?PlayerYaml $playerYaml,
        private ?SlotOptions $options,
        private ?string $rawYaml = null,
    ) {
        if (1 !== preg_match('/^[0-9a-f]{64}$/', $apworldHash)) {
            throw new \InvalidArgumentException('apworldHash must be a 64-character lowercase hex string (SHA-256).');
        }
    }

    public static function fromYaml(string $apworldHash, PlayerYaml $playerYaml): self
    {
        return new self($apworldHash, $playerYaml, null);
    }

    /**
     * Sends a player YAML exactly as written, byte for byte.
     *
     * Parsing a player file in PHP and dumping it again is lossy: PHP turns a quoted numeric key (`'1': 0`)
     * into an int, has one empty value for `[]` and `{}`, and reads `352e9` as a float where Archipelago
     * (PyYAML, YAML 1.1) reads a string. Use this when the caller already holds the player's text.
     */
    public static function fromRawYaml(string $apworldHash, string $playerYaml): self
    {
        if ('' === trim($playerYaml)) {
            throw new \InvalidArgumentException('playerYaml must not be empty.');
        }

        return new self($apworldHash, null, null, $playerYaml);
    }

    public static function fromOptions(string $apworldHash, SlotOptions $options): self
    {
        return new self($apworldHash, null, $options);
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        if (null !== $this->options) {
            return [
                'apworldHash' => $this->apworldHash,
                'options' => $this->options,
            ];
        }

        if (null !== $this->rawYaml) {
            return [
                'apworldHash' => $this->apworldHash,
                'playerYaml' => $this->rawYaml,
            ];
        }

        \assert(null !== $this->playerYaml, 'playerYaml must be set in YAML mode');

        return [
            'apworldHash' => $this->apworldHash,
            'playerYaml' => $this->playerYaml->toYamlString(),
        ];
    }
}
