function a() {
  function render() {}
}
function b() {
  function render() {}
}
const A = {};
A.expoMe = function () {};
const obj = {
  run: function () {},
  go() {},
  arrow: () => {},
};
const arrowTop = () => 1;
items.forEach(function () {});
items.map(() => 2);
class Box {
  open() {}
}
function view() {
  el('button', { onClick: function () { function inner() {} }, nested: { onX: () => 1 } });
  const opts = { onClick: function () {} };
  return { onSave() {} };
}
function dup() {
  const a = { go() {} };
  const b = { go() {} };
}
