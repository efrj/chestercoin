const hre = require("hardhat");

async function main() {
  const [deployer] = await hre.ethers.getSigners();
  const initialSupplyCHC = process.env.INITIAL_SUPPLY_CHC || "21000000";
  const initialSupplyWei = hre.ethers.parseUnits(initialSupplyCHC, 18);

  console.log("Deploying Chestercoin (CHC) ERC-20...");
  console.log("Deployer:", deployer.address);
  console.log("Initial Supply:", initialSupplyCHC, "CHC");

  const Chestercoin = await hre.ethers.getContractFactory("Chestercoin");
  const token = await Chestercoin.deploy(deployer.address, initialSupplyWei);
  await token.waitForDeployment();

  const address = await token.getAddress();
  console.log("Chestercoin (CHC) deployed to:", address);
  console.log("Network:", hre.network.name);
}

main().catch((err) => {
  console.error(err);
  process.exitCode = 1;
});
