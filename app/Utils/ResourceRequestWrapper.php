<?php
namespace App\Utils;

use App\Http\Requests\CollectionCenterCreateRequest;
use Http;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use App\Actions\CollectionCenterActions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Client\HttpClientException;

use function PHPUnit\Framework\throwException;

class ResourceRequestWrapper {

    public function __construct(
        private array $action_classes,
        private object $payload
    )
    {
    }

    public function handle()
    {
        return $this->action_classes[$this->payload->_class]::{$this->payload->_method_name}($this->payload);
    }
}
