<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Api2
 */

/**
 * API2 Abstract Resource
 *
 * @package    Mage_Api2
 *
 * @method string _create(array $filteredData)      creation of an entity, return location header
 * @method void   _delete()                         deletion of an entity
 * @method void   _multiCreate(array $filteredData) processing and creation of a collection
 * @method void   _multiDelete(array $requestData)  deletion of a collection
 * @method void   _multiUpdate(array $filteredData) update of a collection
 * @method array  _retrieve()                       retrieving an entity
 * @method array  _retrieveCollection()             retrieving a collection
 * @method void   _update(array $filteredData)      update of an entity
 */
abstract class Mage_Api2_Model_Resource
{
    /**
     *  Action types
     */
    public const ACTION_TYPE_ENTITY = 'entity';

    public const ACTION_TYPE_COLLECTION  = 'collection';

    /**
     * Operations. Resource method names
     */
    public const OPERATION_CREATE   = 'create';

    public const OPERATION_RETRIEVE = 'retrieve';

    public const OPERATION_UPDATE   = 'update';

    public const OPERATION_DELETE   = 'delete';

    /**
     * Common operations for attributes
     */
    public const OPERATION_ATTRIBUTE_READ  = 'read';

    public const OPERATION_ATTRIBUTE_WRITE = 'write';

    /**
     *  Default error messages
     */
    public const RESOURCE_NOT_FOUND = 'Resource not found.';

    public const RESOURCE_METHOD_NOT_ALLOWED = 'Resource does not support method.';

    public const RESOURCE_METHOD_NOT_IMPLEMENTED = 'Resource method not implemented yet.';

    public const RESOURCE_INTERNAL_ERROR = 'Resource internal error.';

    public const RESOURCE_DATA_PRE_VALIDATION_ERROR = 'Resource data pre-validation error.';

    public const RESOURCE_DATA_INVALID = 'Resource data invalid.';

    //error while checking data inside method
    public const RESOURCE_UNKNOWN_ERROR = 'Resource unknown error.';

    public const RESOURCE_REQUEST_DATA_INVALID = 'The request data is invalid.';

    /**
     *  Default collection resources error messages
     */
    public const RESOURCE_COLLECTION_PAGING_ERROR       = 'Resource collection paging error.';

    public const RESOURCE_COLLECTION_PAGING_LIMIT_ERROR = 'The paging limit exceeds the allowed number.';

    public const RESOURCE_COLLECTION_ORDERING_ERROR     = 'Resource collection ordering error.';

    public const RESOURCE_COLLECTION_FILTERING_ERROR    = 'Resource collection filtering error.';

    public const RESOURCE_COLLECTION_ATTRIBUTES_ERROR   = 'Resource collection including additional attributes error.';

    /**
     *  Default success messages
     */
    public const RESOURCE_UPDATED_SUCCESSFUL = 'Resource updated successful.';

    /**
     * Collection page sizes
     */
    public const PAGE_SIZE_DEFAULT = 10;

    public const PAGE_SIZE_MAX     = 100;

    /**
     * Request
     *
     * @var Mage_Api2_Model_Request
     */
    protected $_request;

    /**
     * Resource type
     *
     * @var string
     */
    protected $_resourceType;

    /**
     * Api type
     *
     * @var string
     */
    protected $_apiType;

    /**
     * API Version
     *
     * @var int
     */
    protected $_version = null;

    /**
     * Response
     *
     * @var Mage_Api2_Model_Response
     */
    protected $_response;

    /**
     * Attribute Filter
     *
     * @var Mage_Api2_Model_Acl_Filter
     */
    protected $_filter;

    /**
     * Renderer
     *
     * @var Mage_Api2_Model_Renderer_Interface
     */
    protected $_renderer;

    /**
     * Api user
     *
     * @var Mage_Api2_Model_Auth_User_Abstract
     */
    protected $_apiUser;

    /**
     * User type
     *
     * @var string
     */
    protected $_userType;

    /**
     * @var Mage_Api2_Model_Resource::ACTION_TYPE_*
     */
    protected $_actionType;

    /**
     * @var Mage_Api2_Model_Resource::OPERATION_*
     */
    protected $_operation;

    /**
     * If TRUE - no rendering will be done and dispatch will return data. Otherwise, by default
     *
     * @var bool
     */
    protected $_returnData = false;

    /**
     * @var Mage_Api2_Model_Multicall
     */
    protected $_multicall;

    /**
     * @var Mage_Core_Model_Store
     */
    protected $_store;

    /**
     * Dispatch
     * To implement the functionality, you must create a method in the parent one.
     *
     * Action type is defined in api2.xml in the routes section and depends on entity (single object)
     * or collection (several objects).
     *
     * HTTP_MULTI_STATUS is used for several status codes in the response
     *
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    public function dispatch()
    {
        switch ($this->getActionType() . $this->getOperation()) {
            /* Create */
            case self::ACTION_TYPE_ENTITY . self::OPERATION_CREATE:
                // Creation of objects is possible only when working with collection
                $this->_critical(self::RESOURCE_METHOD_NOT_IMPLEMENTED);
                // exception thrown
                // no break
            case self::ACTION_TYPE_COLLECTION . self::OPERATION_CREATE:
                // If no of the methods(multi or single) is implemented, request body is not checked
                if (!$this->_checkMethodExist('_create') && !$this->_checkMethodExist('_multiCreate')) {
                    $this->_critical(self::RESOURCE_METHOD_NOT_IMPLEMENTED);
                }

                // If one of the methods(multi or single) is implemented, request body must not be empty
                $requestData = $this->getRequest()->getBodyParams();
                if (empty($requestData)) {
                    $this->_critical(self::RESOURCE_REQUEST_DATA_INVALID);
                }

                // The create action has the dynamic type which depends on data in the request body
                if ($this->getRequest()->isAssocArrayInRequestBody()) {
                    $this->_errorIfMethodNotExist('_create');
                    $filteredData = $this->getFilter()->in($requestData);
                    if (empty($filteredData)) {
                        $this->_critical(self::RESOURCE_REQUEST_DATA_INVALID);
                    }

                    $newItemLocation = $this->_create($filteredData);
                    $this->getResponse()->setHeader('Location', $newItemLocation);
                } else {
                    $this->_errorIfMethodNotExist('_multiCreate');
                    $filteredData = $this->getFilter()->collectionIn($requestData);
                    $this->_multiCreate($filteredData);
                    $this->_render($this->getResponse()->getMessages());
                    $this->getResponse()->setHttpResponseCode(Mage_Api2_Model_Server::HTTP_MULTI_STATUS);
                }

                break;
                /* Retrieve */
            case self::ACTION_TYPE_ENTITY . self::OPERATION_RETRIEVE:
                $this->_errorIfMethodNotExist('_retrieve');
                $retrievedData = $this->_retrieve();
                $filteredData  = $this->getFilter()->out($retrievedData);
                $this->_render($filteredData);
                break;
            case self::ACTION_TYPE_COLLECTION . self::OPERATION_RETRIEVE:
                $this->_errorIfMethodNotExist('_retrieveCollection');
                $retrievedData = $this->_retrieveCollection();
                $filteredData  = $this->getFilter()->collectionOut($retrievedData);
                $this->_render($filteredData);
                break;
                /* Update */
            case self::ACTION_TYPE_ENTITY . self::OPERATION_UPDATE:
                $this->_errorIfMethodNotExist('_update');
                $requestData = $this->getRequest()->getBodyParams();
                if (empty($requestData)) {
                    $this->_critical(self::RESOURCE_REQUEST_DATA_INVALID);
                }

                $filteredData = $this->getFilter()->in($requestData);
                if (empty($filteredData)) {
                    $this->_critical(self::RESOURCE_REQUEST_DATA_INVALID);
                }

                $this->_update($filteredData);
                break;
            case self::ACTION_TYPE_COLLECTION . self::OPERATION_UPDATE:
                $this->_errorIfMethodNotExist('_multiUpdate');
                $requestData = $this->getRequest()->getBodyParams();
                if (empty($requestData)) {
                    $this->_critical(self::RESOURCE_REQUEST_DATA_INVALID);
                }

                $filteredData = $this->getFilter()->collectionIn($requestData);
                $this->_multiUpdate($filteredData);
                $this->_render($this->getResponse()->getMessages());
                $this->getResponse()->setHttpResponseCode(Mage_Api2_Model_Server::HTTP_MULTI_STATUS);
                break;
                /* Delete */
            case self::ACTION_TYPE_ENTITY . self::OPERATION_DELETE:
                $this->_errorIfMethodNotExist('_delete');
                $this->_delete();
                break;
            case self::ACTION_TYPE_COLLECTION . self::OPERATION_DELETE:
                $this->_errorIfMethodNotExist('_multiDelete');
                $requestData = $this->getRequest()->getBodyParams();
                if (empty($requestData)) {
                    $this->_critical(self::RESOURCE_REQUEST_DATA_INVALID);
                }

                $this->_multiDelete($requestData);
                $this->getResponse()->setHttpResponseCode(Mage_Api2_Model_Server::HTTP_MULTI_STATUS);
                break;
            default:
                $this->_critical(self::RESOURCE_METHOD_NOT_IMPLEMENTED);
        }
    }

    /**
     * Trigger error for not-implemented operations
     *
     * @param  string              $methodName
     * @throws Mage_Api2_Exception
     */
    protected function _errorIfMethodNotExist($methodName)
    {
        if (!$this->_checkMethodExist($methodName)) {
            $this->_critical(self::RESOURCE_METHOD_NOT_IMPLEMENTED);
        }
    }

    /**
     * Check method exist
     *
     * @param  string $methodName
     * @return bool
     */
    protected function _checkMethodExist($methodName)
    {
        return method_exists($this, $methodName);
    }

    /**
     * Get request
     *
     * @return Mage_Api2_Model_Request
     * @throws Exception
     */
    public function getRequest()
    {
        if (!$this->_request) {
            throw new Exception('Request is not set.');
        }

        return $this->_request;
    }

    /**
     * Set request
     *
     * @return $this
     */
    public function setRequest(Mage_Api2_Model_Request $request)
    {
        $this->setResourceType($request->getResourceType());
        $this->setApiType($request->getApiType());
        $this->_request = $request;
        return $this;
    }

    /**
     * Get resource type
     * If not exists get from Request
     *
     * @return string
     * @throws Exception
     */
    public function getResourceType()
    {
        if (!$this->_resourceType) {
            $this->setResourceType($this->getRequest()->getResourceType());
        }

        return $this->_resourceType;
    }

    /**
     * Set resource type
     *
     * @param  string $resourceType
     * @return $this
     */
    public function setResourceType($resourceType)
    {
        $this->_resourceType = $resourceType;
        return $this;
    }

    /**
     * Get API type
     * If not exists get from Request.
     *
     * @return string
     * @throws Exception
     */
    public function getApiType()
    {
        if (!$this->_apiType) {
            $this->setApiType($this->getRequest()->getApiType());
        }

        return $this->_apiType;
    }

    /**
     * Set API type
     *
     * @param  string $apiType
     * @return $this
     */
    public function setApiType($apiType)
    {
        $this->_apiType = $apiType;
        return $this;
    }

    /**
     * Determine version from class name
     *
     * @return int
     * @throws Exception
     */
    public function getVersion()
    {
        if ($this->_version === null) {
            if (preg_match('/^.+([1-9]\d*)$/', static::class, $matches)) {
                $this->setVersion($matches[1]);
            } else {
                throw new Exception('Can not determine version from class name');
            }
        }

        return $this->_version;
    }

    /**
     * Set API version
     *
     * @param string $version
     */
    public function setVersion($version)
    {
        $this->_version = (int) $version;
    }

    /**
     * Get response
     *
     * @return Mage_Api2_Model_Response
     * @throws Exception
     */
    public function getResponse()
    {
        if (!$this->_response) {
            throw new Exception('Response is not set.');
        }

        return $this->_response;
    }

    /**
     * Set response
     */
    public function setResponse(Mage_Api2_Model_Response $response)
    {
        $this->_response = $response;
    }

    /**
     * Get filter if not exists create
     *
     * @return Mage_Api2_Model_Acl_Filter
     */
    public function getFilter()
    {
        if (!$this->_filter) {
            /** @var Mage_Api2_Model_Acl_Filter $filter */
            $filter = Mage::getModel('api2/acl_filter', $this);
            $this->setFilter($filter);
        }

        return $this->_filter;
    }

    /**
     * Set filter
     */
    public function setFilter(Mage_Api2_Model_Acl_Filter $filter)
    {
        $this->_filter = $filter;
    }

    /**
     * Get renderer if not exists create
     *
     * @return Mage_Api2_Model_Renderer_Interface
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    public function getRenderer()
    {
        if (!$this->_renderer) {
            $renderer = Mage_Api2_Model_Renderer::factory($this->getRequest()->getAcceptTypes());
            $this->setRenderer($renderer);
        }

        return $this->_renderer;
    }

    /**
     * Set renderer
     */
    public function setRenderer(Mage_Api2_Model_Renderer_Interface $renderer)
    {
        $this->_renderer = $renderer;
    }

    /**
     * Get user type
     * If not exists get from apiUser
     *
     * @return string
     * @throws Exception
     */
    public function getUserType()
    {
        if (!$this->_userType) {
            $this->setUserType($this->getApiUser()->getType());
        }

        return $this->_userType;
    }

    /**
     * Set user type
     *
     * @param  string $userType
     * @return $this
     */
    public function setUserType($userType)
    {
        $this->_userType = $userType;
        return $this;
    }

    /**
     * Get API user
     *
     * @return Mage_Api2_Model_Auth_User_Abstract
     * @throws Exception
     */
    public function getApiUser()
    {
        if (!$this->_apiUser) {
            throw new Exception('API user is not set.');
        }

        return $this->_apiUser;
    }

    /**
     * Set API user
     *
     * @return $this
     */
    public function setApiUser(Mage_Api2_Model_Auth_User_Abstract $apiUser)
    {
        $this->_apiUser = $apiUser;
        return $this;
    }

    /**
     * Get action type
     * If not exists get from Request
     *
     * @return self::ACTION_TYPE_*
     * @throws Exception
     */
    public function getActionType()
    {
        if (!$this->_actionType) {
            $this->setActionType($this->getRequest()->getActionType());
        }

        return $this->_actionType;
    }

    /**
     * Set route type
     *
     * @param  self::ACTION_TYPE_* $actionType
     * @return $this
     */
    public function setActionType($actionType)
    {
        $this->_actionType = $actionType;
        return $this;
    }

    /**
     * Get operation
     * If not exists get from Request
     *
     * @return self::OPERATION_*
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    public function getOperation()
    {
        if (!$this->_operation) {
            $this->setOperation($this->getRequest()->getOperation());
        }

        return $this->_operation;
    }

    /**
     * Set operation
     *
     * @param  self::OPERATION_* $operation
     * @return $this
     */
    public function setOperation($operation)
    {
        $this->_operation = $operation;
        return $this;
    }

    /**
     * Get API2 config
     *
     * @return Mage_Api2_Model_Config
     */
    public function getConfig()
    {
        return Mage::getSingleton('api2/config');
    }

    /**
     * Get working model
     *
     * @return Mage_Core_Model_Abstract
     * @throws Exception
     */
    public function getWorkingModel()
    {
        return Mage::getModel($this->getConfig()->getResourceWorkingModel($this->getResourceType()));
    }

    /**
     * Render data using registered Renderer
     *
     * @param  mixed               $data
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    protected function _render($data)
    {
        $this->getResponse()->setMimeType($this->getRenderer()->getMimeType())
            ->setBody($this->getRenderer()->render($data));
    }

    /**
     * Throw exception, critical error - stop execution
     *
     * @param  string              $message
     * @param  int                 $code
     * @param  bool                $shouldLog Log the error in the log file?
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    protected function _critical($message, $code = null, $shouldLog = true)
    {
        if ($code === null) {
            $errors = $this->_getCriticalErrors();
            if (!isset($errors[$message])) {
                throw new Exception(
                    sprintf('Invalid error "%s" or error code missed.', $message),
                    Mage_Api2_Model_Server::HTTP_INTERNAL_ERROR,
                );
            }

            $code = $errors[$message];
        }

        Mage::dispatchEvent('api2_resource_critical', ['resource' => $this, 'message' => $message, 'code' => $code]);

        throw new Mage_Api2_Exception($message, $code, $shouldLog);
    }

    /**
     * Retrieve array with critical errors mapped to HTTP codes
     *
     * @return array<string, int>
     */
    protected function _getCriticalErrors()
    {
        return [
            '' => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_NOT_FOUND => Mage_Api2_Model_Server::HTTP_NOT_FOUND,
            self::RESOURCE_METHOD_NOT_ALLOWED => Mage_Api2_Model_Server::HTTP_METHOD_NOT_ALLOWED,
            self::RESOURCE_METHOD_NOT_IMPLEMENTED => Mage_Api2_Model_Server::HTTP_METHOD_NOT_ALLOWED,
            self::RESOURCE_DATA_PRE_VALIDATION_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_INTERNAL_ERROR => Mage_Api2_Model_Server::HTTP_INTERNAL_ERROR,
            self::RESOURCE_UNKNOWN_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_REQUEST_DATA_INVALID => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_COLLECTION_PAGING_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_COLLECTION_PAGING_LIMIT_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_COLLECTION_ORDERING_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_COLLECTION_FILTERING_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
            self::RESOURCE_COLLECTION_ATTRIBUTES_ERROR => Mage_Api2_Model_Server::HTTP_BAD_REQUEST,
        ];
    }

    /**
     * Add non-critical error
     *
     * @param  string    $message
     * @param  int       $code
     * @return $this
     * @throws Exception
     */
    protected function _error($message, $code)
    {
        $this->getResponse()->setException(new Mage_Api2_Exception($message, $code));
        return $this;
    }

    /**
     * Add success message
     *
     * @param  string    $message
     * @param  int       $code
     * @param  array     $params
     * @return $this
     * @throws Exception
     */
    protected function _successMessage($message, $code, $params = [])
    {
        $this->getResponse()->addMessage($message, $code, $params, Mage_Api2_Model_Response::MESSAGE_TYPE_SUCCESS);
        return $this;
    }

    /**
     * Add error message
     *
     * @param  string    $message
     * @param  int       $code
     * @param  array     $params
     * @return $this
     * @throws Exception
     */
    protected function _errorMessage($message, $code, $params = [])
    {
        $this->getResponse()->addMessage($message, $code, $params, Mage_Api2_Model_Response::MESSAGE_TYPE_ERROR);
        return $this;
    }

    /**
     * Set navigation parameters and apply filters from URL params
     *
     * @return $this
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    final protected function _applyCollectionModifiers(Varien_Data_Collection_Db $collection)
    {
        $pageNumber = $this->getRequest()->getPageNumber();
        if ($pageNumber !== null && (!is_numeric($pageNumber) || $pageNumber < 0)) {
            $this->_critical(self::RESOURCE_COLLECTION_PAGING_ERROR);
        }

        $pageSize = $this->getRequest()->getPageSize();
        if ($pageSize === null || $pageSize === '') {
            $pageSize = self::PAGE_SIZE_DEFAULT;
        } elseif (!is_numeric($pageSize) || $pageSize < 0 || $pageSize > self::PAGE_SIZE_MAX) {
            $this->_critical(self::RESOURCE_COLLECTION_PAGING_LIMIT_ERROR);
        }

        $orderField = $this->getRequest()->getOrderField();

        if ($orderField !== null) {
            $operation = self::OPERATION_ATTRIBUTE_READ;
            if (!is_string($orderField)
                || !array_key_exists($orderField, $this->getAvailableAttributes($this->getUserType(), $operation))
            ) {
                $this->_critical(self::RESOURCE_COLLECTION_ORDERING_ERROR);
            }

            $collection->setOrder($orderField, $this->getRequest()->getOrderDirection());
        }

        $collection->setCurPage($pageNumber)->setPageSize($pageSize);

        return $this->_applyFilter($collection);
    }

    /**
     * Validate filter data and apply it to collection if possible
     *
     * @return $this
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    protected function _applyFilter(Varien_Data_Collection_Db $collection)
    {
        $filter = $this->getRequest()->getFilter();

        if (!$filter) {
            return $this;
        }

        if (!is_array($filter)) {
            $this->_critical(self::RESOURCE_COLLECTION_FILTERING_ERROR);
        }

        $methodName = method_exists($collection, 'addAttributeToFilter') ? 'addAttributeToFilter' : 'addFieldToFilter';

        $allowedAttributes = $this->getFilter()->getAllowedAttributes(self::OPERATION_ATTRIBUTE_READ);

        foreach ($filter as $filterEntry) {
            if (!is_array($filterEntry)
                || !array_key_exists('attribute', $filterEntry)
                || !in_array($filterEntry['attribute'], $allowedAttributes)
            ) {
                $this->_critical(self::RESOURCE_COLLECTION_FILTERING_ERROR);
            }

            $attributeCode = $filterEntry['attribute'];

            unset($filterEntry['attribute']);

            try {
                $collection->$methodName($attributeCode, $filterEntry);
            } catch (Exception) {
                $this->_critical(self::RESOURCE_COLLECTION_FILTERING_ERROR);
            }
        }

        return $this;
    }

    /**
     * Perform multiple calls to subresources of specified resource
     *
     * @param  string                   $resourceInstanceId
     * @return Mage_Api2_Model_Response
     * @throws Exception
     */
    protected function _multicall($resourceInstanceId)
    {
        if (!$this->_multicall) {
            $this->_multicall = Mage::getModel('api2/multicall');
        }

        $resourceName = $this->getResourceType();
        return $this->_multicall->call($resourceInstanceId, $resourceName, $this->getRequest());
    }

    /**
     * Create model of specified resource and configure it with current object attributes
     *
     * @param  string                   $resourceId    Resource identifier
     * @param  array                    $requestParams Parameters to be set to request
     * @return Mage_Api2_Model_Resource
     * @throws Exception
     * @throws Mage_Api2_Exception
     */
    protected function _getSubModel($resourceId, array $requestParams)
    {
        $resourceModel = Mage_Api2_Model_Dispatcher::loadResourceModel(
            $this->getConfig()->getResourceModel($resourceId),
            $this->getApiType(),
            $this->getUserType(),
            $this->getVersion(),
        );

        /** @var Mage_Api2_Model_Request $request */
        $request = Mage::getModel('api2/request');

        $request->setParams($requestParams);

        $resourceModel
            ->setRequest($request) // request MUST be set first
            ->setApiUser($this->getApiUser())
            ->setApiType($this->getApiType())
            ->setResourceType($resourceId)
            ->setOperation($this->getOperation())
            ->setReturnData(true);

        return $resourceModel;
    }

    /**
     * Check ACL permission for specified resource with current other conditions
     *
     * @param  string    $resourceId Resource identifier
     * @return bool
     * @throws Exception
     */
    protected function _isSubCallAllowed($resourceId)
    {
        /** @var Mage_Api2_Model_Acl_Global $globalAcl */
        $globalAcl = Mage::getSingleton('api2/acl_global');

        try {
            return $globalAcl->isAllowed($this->getApiUser(), $resourceId, $this->getOperation());
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            throw new Exception('Invalid arguments for isAllowed() call', $mageApi2Exception->getCode(), $mageApi2Exception);
        }
    }

    /**
     * Set 'returnData' flag
     *
     * @param  bool  $flag
     * @return $this
     */
    public function setReturnData($flag)
    {
        $this->_returnData = $flag;
        return $this;
    }

    /**
     * Get resource location
     *
     * @param  Mage_Core_Model_Abstract $resource
     * @return string                   URL
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    protected function _getLocation($resource)
    {
        /** @var Mage_Api2_Model_Route_ApiType $apiTypeRoute */
        $apiTypeRoute = Mage::getModel('api2/route_apiType');

        $chain = $apiTypeRoute->chain(
            new Zend_Controller_Router_Route($this->getConfig()->getRouteWithEntityTypeAction($this->getResourceType())),
        );
        $params = [
            'api_type' => $this->getRequest()->getApiType(),
            'id'       => $resource->getId(),
        ];
        $uri = $chain->assemble($params);

        return '/' . $uri;
    }

    /**
     * Resource specific method to retrieve attributes' codes. May be overridden in child.
     *
     * @return array<string, string>|array<void>
     */
    protected function _getResourceAttributes()
    {
        return [];
    }

    /**
     * Get available attributes of API resource
     *
     * @param  string    $userType
     * @param  string    $operation
     * @return array
     * @throws Exception
     */
    public function getAvailableAttributes($userType, $operation)
    {
        $available     = $this->getAvailableAttributesFromConfig();
        $excludedAttrs = $this->getExcludedAttributes($userType, $operation);
        $includedAttrs = $this->getIncludedAttributes($userType, $operation);
        $entityOnlyAttrs = $this->getEntityOnlyAttributes($userType, $operation);
        $resourceAttrs = $this->_getResourceAttributes();

        // if resource returns not-associative array - attributes' codes only
        if (key($resourceAttrs) === 0) {
            $resourceAttrs = array_combine($resourceAttrs, $resourceAttrs);
        }

        foreach ($resourceAttrs as $attrCode => $attrLabel) {
            $available[$attrCode] ??= empty($attrLabel) ? $attrCode : $attrLabel;
        }

        foreach (array_keys($available) as $code) {
            if (in_array($code, $excludedAttrs) || ($includedAttrs && !in_array($code, $includedAttrs))) {
                unset($available[$code]);
            }

            if (in_array($code, $entityOnlyAttrs)) {
                $available[$code] .= ' *';
            }
        }

        return $available;
    }

    /**
     * Get excluded attributes for user type
     *
     * @param  string    $userType
     * @param  string    $operation
     * @return array
     * @throws Exception
     */
    public function getExcludedAttributes($userType, $operation)
    {
        return $this->getConfig()->getResourceExcludedAttributes($this->getResourceType(), $userType, $operation);
    }

    /**
     * Get forced attributes
     *
     * @return array
     * @throws Exception
     */
    public function getForcedAttributes()
    {
        return $this->getConfig()->getResourceForcedAttributes($this->getResourceType(), $this->getUserType());
    }

    /**
     * Retrieve list of included attributes
     *
     * @param  string                                          $userType      API user type
     * @param  Mage_Api2_Model_Resource::OPERATION_ATTRIBUTE_* $operationType
     * @return array
     * @throws Exception
     */
    public function getIncludedAttributes($userType, $operationType)
    {
        return $this->getConfig()->getResourceIncludedAttributes($this->getResourceType(), $userType, $operationType);
    }

    /**
     * Retrieve list of entity only attributes
     *
     * @param  string                                          $userType      API user type
     * @param  Mage_Api2_Model_Resource::OPERATION_ATTRIBUTE_* $operationType
     * @return array
     * @throws Exception
     */
    public function getEntityOnlyAttributes($userType, $operationType)
    {
        return $this->getConfig()->getResourceEntityOnlyAttributes($this->getResourceType(), $userType, $operationType);
    }

    /**
     * Get available attributes of API resource from configuration file
     *
     * @return array
     * @throws Exception
     */
    public function getAvailableAttributesFromConfig()
    {
        return $this->getConfig()->getResourceAttributes($this->getResourceType());
    }

    /**
     * Get available attributes of API resource from data base
     *
     * @return array
     * @throws Exception
     * @throws Mage_Core_Exception
     * @throws Zend_Cache_Exception
     */
    public function getDbAttributes()
    {
        $available = [];
        $workModel = $this->getConfig()->getResourceWorkingModel($this->getResourceType());

        if ($workModel) {
            /** @var Mage_Core_Model_Resource_Db_Abstract $resource */
            $resource = Mage::getResourceModel($workModel);

            if (method_exists($resource, 'getMainTable')) {
                $available = array_keys($resource->getReadConnection()->describeTable($resource->getMainTable()));
            }
        }

        return $available;
    }

    /**
     * Get EAV attributes of working model
     *
     * @param  bool                  $onlyVisible   OPTIONAL Show only the attributes which are visible on frontend
     * @param  bool                  $excludeSystem OPTIONAL Exclude attributes marked as system
     * @return array<string, string>
     * @throws Exception
     * @throws Mage_Core_Exception
     */
    public function getEavAttributes($onlyVisible = false, $excludeSystem = false)
    {
        $attributes = [];
        $model = $this->getConfig()->getResourceWorkingModel($this->getResourceType());

        /** @var Mage_Eav_Model_Entity_Type $entityType */
        $entityType = Mage::getSingleton('eav/config')->getEntityType($model, 'entity_model');

        /** @var Mage_Eav_Model_Entity_Attribute $attribute */
        foreach ($entityType->getAttributeCollection() as $attribute) {
            if ($onlyVisible && !$attribute->getIsVisible()) {
                continue;
            }

            if ($excludeSystem && $attribute->getIsSystem()) {
                continue;
            }

            $attributes[$attribute->getAttributeCode()] = $attribute->getFrontendLabel();
        }

        return $attributes;
    }

    /**
     * Retrieve current store according to request and API user type
     *
     * Customers and guests read the catalog as the storefront shows it: a requested store must be an active
     * store view, not the admin scope. Without a store parameter they get the default store view.
     *
     * @return Mage_Core_Model_Store
     * @throws Exception
     */
    protected function _getStore()
    {
        if ($this->_store) {
            return $this->_store;
        }

        $storeParam = $this->getRequest()->getParam('store');
        try {
            if ($storeParam !== null && !is_string($storeParam) && !is_int($storeParam)) {
                // a list of values instead of one store code or id
                throw new Mage_Core_Model_Store_Exception('Invalid store requested.');
            }

            if ($this->getUserType() != Mage_Api2_Model_Auth_User_Admin::USER_TYPE) {
                // customer or guest role; no store, an empty one or "0" means the default store view
                if (in_array($storeParam, [null, '', '0', 0], true)) {
                    $store = Mage::app()->getDefaultStoreView();
                } else {
                    $store = Mage::app()->getStore($storeParam);
                    if ($store === null || $store->isAdmin() || (int) $store->getIsActive() !== 1) {
                        throw new Mage_Core_Model_Store_Exception('Store is not available to this API user type.');
                    }
                }
            } else {
                // admin role
                $store = Mage::app()->getStore($storeParam ?? Mage_Catalog_Model_Abstract::DEFAULT_STORE_ID);
            }

            if ($store === null) {
                // no default store view
                throw new Mage_Core_Model_Store_Exception('Invalid store requested.');
            }

            $this->_store = $store;
        } catch (Mage_Core_Model_Store_Exception) {
            // store does not exist, or the API user type may not use it
            $this->_critical('Requested store is invalid', Mage_Api2_Model_Server::HTTP_BAD_REQUEST);
        }

        return $this->_store;
    }
}
