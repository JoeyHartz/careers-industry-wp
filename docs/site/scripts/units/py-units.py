"""Reads Python source on stdin, prints a JSON list of {name, kind, start, end}."""
import ast
import json
import sys

src = sys.stdin.read()
tree = ast.parse(src)
out = []


def visit(node, stack, in_class):
    for child in ast.iter_child_nodes(node):
        if isinstance(child, ast.ClassDef):
            visit(child, stack + [child.name], True)
        elif isinstance(child, (ast.FunctionDef, ast.AsyncFunctionDef)):
            start = min([child.lineno] + [d.lineno for d in child.decorator_list])
            out.append({
                "name": ".".join(stack + [child.name]),
                "kind": "method" if in_class else "function",
                "start": start,
                "end": child.end_lineno,
            })
            visit(child, stack + [child.name], False)
        else:
            visit(child, stack, in_class)


visit(tree, [], False)
out.sort(key=lambda u: u["start"])
print(json.dumps(out))
