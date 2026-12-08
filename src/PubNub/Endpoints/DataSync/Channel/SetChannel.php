<?php

namespace PubNub\Endpoints\DataSync\Channel;

use PubNub\Endpoints\DataSync\DataSyncEndpoint;
use PubNub\Endpoints\DataSync\Traits\HasIfMatch;
use PubNub\Endpoints\DataSync\Traits\HasPayloadAndStatus;
use PubNub\Enums\PNHttpMethod;
use PubNub\Enums\PNOperationType;
use PubNub\Exceptions\PubNubValidationException;
use PubNub\Models\Consumer\DataSync\PNDataSyncChannelResult;

/**
 * Replaces a DataSync channel in full, or creates it when it doesn't exist yet.
 *
 * Anything left unset is cleared, so use updateChannel() when only some fields should change.
 * Without ifMatchesETag() a missing channel is created; with it, the request only ever updates.
 * Channel is a predefined entity class, so entityClass may be left out and defaults to "Channel"
 * on creation. It is immutable, so on an existing channel it has to be left out or match the
 * stored one.
 *
 * Access Manager permissions: get and update with ifMatchesETag(); without it, get and create for
 * a channel that doesn't exist, or get and update for one that does. Grant get, create and update
 * when it isn't known which.
 */
class SetChannel extends DataSyncEndpoint
{
    use HasPayloadAndStatus;
    use HasIfMatch;

    protected const RESOURCE = "channels";
    protected const MEDIA_TYPE = "application/vnd.pubnub.objects.channel+json;version=1";

    protected string $endpointHttpMethod = PNHttpMethod::PUT;
    protected int $endpointOperationType = PNOperationType::PNDataSyncSetChannelOperation;
    protected string $endpointName = "SetChannel";

    protected ?string $entityClass = null;

    protected ?int $entityClassVersion = null;

    protected ?string $entityClassLevel = null;

    /**
     * @return $this
     */
    public function channelId(string $channelId): static
    {
        $this->id = $channelId;
        return $this;
    }

    /**
     * Only needed when the key defines a class that derives from Channel.
     *
     * @return $this
     */
    public function entityClass(string $entityClass): static
    {
        $this->entityClass = $entityClass;
        return $this;
    }

    /**
     * @return $this
     */
    public function entityClassVersion(int $entityClassVersion): static
    {
        $this->entityClassVersion = $entityClassVersion;
        return $this;
    }

    /**
     * Either "Global" or "SubKey". Only used when the channel is created.
     *
     * @return $this
     */
    public function entityClassLevel(string $entityClassLevel): static
    {
        $this->entityClassLevel = $entityClassLevel;
        return $this;
    }

    /**
     * @throws PubNubValidationException
     */
    protected function validateParams(): void
    {
        $this->validateSubscribeKey();
        $this->validateId("channelId");
        $this->validateClassVersion($this->entityClassVersion, "entityClassVersion");
    }

    /**
     * @return string
     */
    protected function buildData()
    {
        $data = [];

        if ($this->entityClass !== null && $this->entityClass !== '') {
            $data['entityClass'] = $this->entityClass;
        }

        $data['entityClassVersion'] = $this->entityClassVersion;

        if ($this->entityClassLevel !== null && $this->entityClassLevel !== '') {
            $data['entityClassLevel'] = $this->entityClassLevel;
        }

        return $this->envelopeData($this->withPayloadAndStatus($data));
    }

    public function sync(): PNDataSyncChannelResult
    {
        return parent::sync();
    }

    /**
     * @param array<string, mixed> $result
     */
    protected function createResponse($result): PNDataSyncChannelResult
    {
        return PNDataSyncChannelResult::fromPayload($result);
    }
}
