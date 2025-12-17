<?php

namespace App\Classes;

class TinyQueue
{
    private $data;
    public $length;
    private $compare;

    public function __construct(array $data = [], callable $compare = null)
    {
        $this->data = $data;
        $this->length = count($data);
        $this->compare = $compare ?: function ($a, $b) {
            return $a < $b ? -1 : ($a > $b ? 1 : 0);
        };

        if ($this->length > 0) {
            for ($i = ($this->length >> 1) - 1; $i >= 0; $i--) {
                $this->_down($i);
            }
        }
    }

    public function push($item)
    {
        $this->data[] = $item;
        $this->_up($this->length++);
    }

    public function pop()
    {
        if ($this->length === 0) {
            return null;
        }

        $top = $this->data[0];
        $bottom = array_pop($this->data);

        if (--$this->length > 0) {
            $this->data[0] = $bottom;
            $this->_down(0);
        }

        return $top;
    }

    public function peek()
    {
        return $this->data[0] ?? null;
    }

    private function _up($pos)
    {
        $data = &$this->data;
        $compare = $this->compare;
        $item = $data[$pos];

        while ($pos > 0) {
            $parent = ($pos - 1) >> 1;
            $current = $data[$parent];
            if ($compare($item, $current) >= 0) {
                break;
            }
            $data[$pos] = $current;
            $pos = $parent;
        }

        $data[$pos] = $item;
    }

    private function _down($pos)
    {
        $data = &$this->data;
        $compare = $this->compare;
        $halfLength = $this->length >> 1;
        $item = $data[$pos];

        while ($pos < $halfLength) {
            $bestChild = ($pos << 1) + 1; // initially it is the left child
            $right = $bestChild + 1;

            if ($right < $this->length && $compare($data[$right], $data[$bestChild]) < 0) {
                $bestChild = $right;
            }
            if ($compare($data[$bestChild], $item) >= 0) {
                break;
            }

            $data[$pos] = $data[$bestChild];
            $pos = $bestChild;
        }

        $data[$pos] = $item;
    }
}