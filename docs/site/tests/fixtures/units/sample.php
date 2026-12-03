<?php
function top_level( $a ) {
	return $a;
}

class Greeter {
	public function hello() {
		$f = function () {
			return 1;
		};
		return $f();
	}

	abstract protected function todo();

	public static function make(): self {
		return new self();
	}
}

$closure = function () {
	return 2;
};

function after_class() {
	return Greeter::class;
}
