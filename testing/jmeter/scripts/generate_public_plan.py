import xml.etree.ElementTree as ET
from pathlib import Path

source = Path("testing/jmeter/plans/00_smoke_test_v2.jmx")
target = Path("testing/jmeter/plans/01_public_endpoints.jmx")

tree = ET.parse(source)
root = tree.getroot()

removed = 0

for parent in root.iter("hashTree"):
    children = list(parent)

    for i, child in enumerate(children):
        if (
            child.tag == "HTTPSamplerProxy"
            and child.get("testname") == "JM01 - AI Health Check"
        ):
            assert children[i + 1].tag == "hashTree"
            parent.remove(children[i + 1])
            parent.remove(child)
            removed += 1

assert removed == 1

samplers = list(root.iter("HTTPSamplerProxy"))
assert len(samplers) == 2

ET.indent(root, space="  ")
tree.write(target, encoding="UTF-8", xml_declaration=True)

ET.parse(target)

print("PUBLIC ENDPOINT TEST PLAN READY")
print("File:", target.resolve())

for sampler in samplers:
    print("Scenario:", sampler.get("testname"))

print("Original smoke test preserved")
