import { parse } from 'acorn';

const FN = new Set(['FunctionExpression', 'ArrowFunctionExpression']);
const isFn = (n) => n && FN.has(n.type);

function parseSource(text, file) {
  const base = { ecmaVersion: 'latest', locations: true, allowHashBang: true, allowReturnOutsideFunction: true };
  try {
    return parse(text, { ...base, sourceType: 'script' });
  } catch (scriptErr) {
    try {
      return parse(text, { ...base, sourceType: 'module' });
    } catch (moduleErr) {
      throw new Error(`Cannot parse ${file}: ${moduleErr.message}`);
    }
  }
}

// Static dotted name of an assignment target: `a`, `A.expoMe`, `module.exports`. null if dynamic.
function staticName(n) {
  if (n.type === 'Identifier') return n.name;
  if (n.type === 'MemberExpression' && !n.computed && n.property.type === 'Identifier') {
    const left = n.object.type === 'ThisExpression' ? '' : staticName(n.object);
    if (left === null) return null;
    return left ? `${left}.${n.property.name}` : n.property.name;
  }
  return null;
}

function keyName(key, computed) {
  if (computed) return null;
  if (key.type === 'Identifier') return key.name;
  if (key.type === 'PrivateIdentifier') return `#${key.name}`;
  if (key.type === 'Literal' && typeof key.value === 'string') return key.value;
  return null;
}

export function jsUnits(text, file = '(unknown)') {
  const ast = parseSource(text, file);
  const units = [];

  function add(name, kind, owner, stack) {
    units.push({
      name: [...stack, name].join('.'),
      kind,
      start: owner.loc.start.line,
      end: owner.loc.end.line,
    });
  }

  function children(node, stack, supp) {
    for (const key of Object.keys(node)) {
      const v = node[key];
      if (Array.isArray(v)) v.forEach((c) => c && typeof c.type === 'string' && walk(c, stack, supp));
      else if (v && typeof v.type === 'string') walk(v, stack, supp);
    }
  }

  // A function with a known name: record it, then walk inside with the name pushed.
  function named(fn, name, owner, stack, kind = 'function') {
    add(name, kind, owner, stack);
    children(fn, [...stack, name], false);
  }

  // supp: inside an object literal passed as a call argument; its function properties are not units.
  function walk(node, stack, supp) {
    switch (node.type) {
      case 'FunctionDeclaration':
        if (node.id) return named(node, node.id.name, node, stack);
        break;
      case 'FunctionExpression':
        if (node.id) return named(node, node.id.name, node, stack);
        break;
      case 'VariableDeclaration': {
        for (const d of node.declarations) {
          const owner = node.declarations.length === 1 ? node : d;
          if (d.id.type === 'Identifier' && isFn(d.init)) {
            named(d.init, d.id.name, owner, stack);
          } else if (d.id.type === 'Identifier' && d.init && d.init.type === 'ClassExpression' && !d.init.id) {
            children(d.init, [...stack, d.id.name], false);
          } else {
            children(d, stack, false);
          }
        }
        return undefined;
      }
      case 'AssignmentExpression': {
        const name = isFn(node.right) ? staticName(node.left) : null;
        if (name) return named(node.right, name, node, stack);
        break;
      }
      case 'CallExpression':
      case 'NewExpression': {
        walk(node.callee, stack, false);
        for (const a of node.arguments) walk(a, stack, a.type === 'ObjectExpression');
        return undefined;
      }
      case 'Property':
      case 'PropertyDefinition': {
        if (supp && isFn(node.value)) return children(node.value, stack, false);
        const name = isFn(node.value) ? keyName(node.key, node.computed) : null;
        if (name) return named(node.value, name, node, stack);
        break;
      }
      case 'MethodDefinition': {
        const name = keyName(node.key, node.computed);
        if (name) return named(node.value, name, node, stack, 'method');
        break;
      }
      case 'ClassDeclaration':
      case 'ClassExpression':
        return children(node, node.id ? [...stack, node.id.name] : stack, false);
      default:
    }
    return children(node, stack, isFn(node) || node.type === 'FunctionDeclaration' ? false : supp);
  }

  walk(ast, [], false);
  units.sort((a, b) => a.start - b.start || a.end - b.end);
  return units;
}
