<?php
declare(strict_types=1);

namespace Mconnect\EmailLog\Model;

/**
 * Carries template data from TransportBuilder calls to the transport it builds, and from the
 * transport to the sendMessage() plugin. Shared (singleton) for the request or cron run.
 */
class CaptureContext
{
    /** @var \SplObjectStorage */
    private $builders;

    /** @var \SplObjectStorage */
    private $transports;

    public function __construct()
    {
        $this->builders = new \SplObjectStorage();
        $this->transports = new \SplObjectStorage();
    }

    /**
     * @param object $builder
     * @param array<string, mixed> $data
     */
    public function addBuilderData($builder, array $data): void
    {
        $current = $this->builders->offsetExists($builder) ? $this->builders[$builder] : [];
        $this->builders[$builder] = array_merge($current, $data);
    }

    /**
     * @param object $builder
     * @return array<string, mixed>
     */
    public function takeBuilderData($builder): array
    {
        if (!$this->builders->offsetExists($builder)) {
            return [];
        }
        $data = $this->builders[$builder];
        $this->builders->offsetUnset($builder);
        return $data;
    }

    /**
     * @param object $transport
     * @param array<string, mixed> $data
     */
    public function attachToTransport($transport, array $data): void
    {
        $this->transports[$transport] = $data;
    }

    /**
     * @param object $transport
     * @return array<string, mixed>
     */
    public function takeTransportData($transport): array
    {
        if (!$this->transports->offsetExists($transport)) {
            return [];
        }
        $data = $this->transports[$transport];
        $this->transports->offsetUnset($transport);
        return $data;
    }
}
