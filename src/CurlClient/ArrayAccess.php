<?php
namespace AppZz\Http\CurlClient;

class ArrayAccess implements \ArrayAccess, \Countable {

    protected $_container = array();

    public function __construct (array $array = [])
    {
        if ( ! empty ($array))
        {
            $this->_container = $array;
        }
    }

    public function offsetExists (mixed $offset) : bool
    {
        return isset($this->_container[$offset]);
    }

    public function offsetGet (mixed $offset) : mixed
    {
        return $this->offsetExists($offset) ? $this->_container[$offset] : NULL;
    }

    public function offsetSet (mixed $offset, mixed $value) : void
    {
        if (empty($offset)) {
            $this->_container[] = $value;
        } else {
            $this->_container[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset) : void
    {
        if ($this->offsetExists($offset)) {
            unset($this->_container[$offset]);
        }
    }

    public function count() : int
    {
        return count($this->_container);
    }

    public function asArray ()
    {
        return $this->_container;
    }
}
