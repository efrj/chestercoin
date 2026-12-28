// SPDX-License-Identifier: MIT
pragma solidity ^0.8.28;

import {ERC20} from "@openzeppelin/contracts/token/ERC20/ERC20.sol";
import {ERC20Burnable} from "@openzeppelin/contracts/token/ERC20/extensions/ERC20Burnable.sol";
import {ERC20Permit} from "@openzeppelin/contracts/token/ERC20/extensions/ERC20Permit.sol";
import {Ownable} from "@openzeppelin/contracts/access/Ownable.sol";

/**
 * @title Chestercoin (CHC) Official ERC-20 Token
 * @notice Fixed-cap ERC-20 representation of Chestercoin (CHC) for EVM networks
 *         (Ethereum, Base, Polygon, Arbitrum, BSC).
 * @dev Hard cap of 21,000,000 CHC (18 decimals), burnable, with EIP-2612 gasless permit approvals.
 */
contract Chestercoin is ERC20, ERC20Burnable, ERC20Permit, Ownable {
    /// @notice Hard cap mirroring Chestercoin Layer 1: 21,000,000 CHC
    uint256 public constant MAX_SUPPLY = 21_000_000 * 10 ** 18;

    /// @notice Whether future minting has been permanently disabled
    bool public mintingFinished;

    error CapExceeded(uint256 requested, uint256 available);
    error MintingIsFinished();

    event MintingFinished();

    /**
     * @param initialHolder Address that receives the initial minted supply
     * @param initialSupply Initial amount to mint in wei (18 decimals), must be <= MAX_SUPPLY
     */
    constructor(address initialHolder, uint256 initialSupply)
        ERC20("Chestercoin", "CHC")
        ERC20Permit("Chestercoin")
        Ownable(initialHolder)
    {
        if (initialSupply > MAX_SUPPLY) {
            revert CapExceeded(initialSupply, MAX_SUPPLY);
        }
        if (initialSupply > 0) {
            _mint(initialHolder, initialSupply);
        }
    }

    /**
     * @notice Mint additional CHC up to MAX_SUPPLY (e.g., for bridge/liquidity releases)
     */
    function mint(address to, uint256 amount) external onlyOwner {
        if (mintingFinished) {
            revert MintingIsFinished();
        }
        uint256 available = MAX_SUPPLY - totalSupply();
        if (amount > available) {
            revert CapExceeded(amount, available);
        }
        _mint(to, amount);
    }

    /**
     * @notice Permanently lock minting forever (irreversible)
     */
    function finishMinting() external onlyOwner {
        if (mintingFinished) {
            revert MintingIsFinished();
        }
        mintingFinished = true;
        emit MintingFinished();
    }
}
