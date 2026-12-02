<?php

use SilverStripe\Model\List\ArrayList;
use SilverStripe\Model\ArrayData;
use SilverStripe\ORM\DataList;
use SilverStripe\TagField\TagField;

/**
 *
 * @author Hudhaifa Shatnawi <hudhaifa.shatnawi@gmail.com>
 * @version 1.0, Sep 29, 2016 - 3:26:27 PM
 */
class AuthorField
        extends TagField {

    /**
     * @var string
     */
    protected $titleFunction = 'Title';

    /**
     * @return string
     */
    public function getTitleFunction() {
        return $this->titleFunction;
    }

    /**
     * @param string $titleField
     *
     * @return $this
     */
    public function setTitleFunction($titleField) {
        $this->titleFunction = $titleField;

        return $this;
    }

    /**
     * @return ArrayList
     */
    protected function getOptions($onlySelected = false) {
        $options = ArrayList::create();

        $source = $this->getSource();

        if (!$source) {
            $source = new ArrayList();
        }

        $dataClass = $source->dataClass();

        $values = $this->Value();

        // Mark selected tags while still returning a full list of possible options
        $ids = array(); // empty fallback array for comparing
        $values = $this->Value();
        if ($values) {
            // @TODO conversion from array to DataList to array...(?)
            if (is_array($values)) {
                $values = DataList::create($dataClass)->filter('ID', $values);
            }
            $ids = $values->column('ID');
        }

        $titleField = $this->getTitleFunction();

        foreach ($source as $object) {
            $options->push(
                    ArrayData::create(array(
                        'Title' => $object->$titleField(),
                        'Value' => $object->ID,
                        'Selected' => in_array($object->ID, $ids),
                    ))
            );
        }

        return $options;
    }

}
