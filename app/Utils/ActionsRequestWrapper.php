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

class ActionsRequestWrapper {

    public function __construct(
        private array $action_classes,
        private array $validation_classes,
        Request $request
    )
    {

    }

    public function handle($request)
    {
        return $this->action_classes[$request->_class]::{$request->_method_name}(
            isset($this->validation_classes[$request->_validation_class])
            ? app($this->validation_classes[$request->_validation_class])
            : $request
        );
    }
}
